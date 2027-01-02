<?php

namespace App\Services;

use App\Models\Tour;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class TourCatalog
{
    private static function fields(): array
    {
        return array_diff((new Tour)->getFillable(), ['main_image', 'gallery', 'is_active']);
    }

    public static function export(): string
    {
        return Tour::ordered()->get()->map(fn (Tour $tour) => $tour->only(self::fields()))
            ->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public static function uploaded(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());

        return match ($ext) {
            'docx', 'xlsx' => self::parse(json_encode(OfficeTours::read($file->getRealPath(), $ext), JSON_THROW_ON_ERROR)),
            'xml', 'json' => self::parse($file->get()),
            default => throw new InvalidArgumentException('Выберите XML, JSON, DOCX или XLSX.'),
        };
    }

    public static function parse(string $source): array
    {
        if (str_contains($source, "\0")) {
            throw new InvalidArgumentException('Используйте кодировку UTF-8.');
        }
        $source = ltrim(Str::replaceStart("\xEF\xBB\xBF", '', $source), " \t\n\r");
        $rows = str_starts_with($source, '<') ? self::xml($source) : json_decode($source, true, 32);
        if (! is_array($rows) || ! array_is_list($rows) || ! $rows) {
            throw new InvalidArgumentException('Ожидается список туров XML или JSON.');
        }
        $rules = [
            'slug' => 'required|string|alpha_dash:ascii|max:255',
            'title' => 'required|string|max:255',
            'category' => 'required|in:wine,mountain,oneday,multiday',
            'duration_days' => 'required|string|max:120',
            'short_description' => 'required|string',
            'full_description' => 'required|string',
            'price' => 'required|numeric|between:0,99999999.99',
            'price_type' => 'required|in:person,group,vehicle',
            'currency' => 'required|string|max:10',
            'rating' => 'nullable|numeric|between:0,5',
            'reviews_count' => 'nullable|integer|min:0',
            'sort_order' => 'nullable|integer',
            'map_embed_url' => 'nullable|url:http,https|max:2048',
            'video_url' => 'nullable|url:http,https|max:255',
            'canonical_url' => 'nullable|url:http,https|max:255',
            'daily_price' => 'nullable|numeric|between:0.01,99999999.99',
            'day_count' => 'required_with:vehicle_options,daily_price|nullable|integer|between:1,365',
            'vehicle_options' => 'nullable|list|max:20',
            'vehicle_options.*.name' => 'required|string|distinct|max:60',
            'vehicle_options.*.capacity' => 'required|integer|between:1,50',
            'vehicle_options.*.rate' => 'required|numeric|between:0.01,273972.60',
            'itinerary' => 'nullable|list',
            'itinerary.*.day_number' => 'required|string',
            'itinerary.*.title' => 'required|string',
            'itinerary.*.description' => 'required|string',
        ];
        foreach (['included', 'excluded', 'highlights', 'seo_keywords', 'available_dates'] as $key) {
            $rules[$key] = 'nullable|list';
            $rules[$key.'.*'] = $key === 'available_dates' ? 'date_format:Y-m-d' : 'string';
        }
        foreach (self::fields() as $field) {
            $rules[$field] ??= 'nullable|string';
        }
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                throw new InvalidArgumentException('Неверная структура тура.');
            }
            $row = Arr::only($row, self::fields());
            foreach (['rating', 'sort_order', 'reviews_count'] as $key) {
                if (! isset($row[$key])) {
                    unset($row[$key]);
                }
            }
            $validator = Validator::make($row, $rules);
            if ($validator->fails()) {
                throw new InvalidArgumentException('Тур №'.($index + 1).' — '.$validator->errors()->first());
            }
            $rate = ! empty($row['vehicle_options']) ? min(array_column($row['vehicle_options'], 'rate')) : ($row['daily_price'] ?? 0);
            if ($rate * ($row['day_count'] ?? 1) > 99999999.99) {
                throw new InvalidArgumentException('Слишком высокая стоимость тура.');
            }
            $row['full_description'] = Str::sanitizeHtml($row['full_description']);
            $rows[$index] = $row;
        }

        return $rows;
    }

    public static function process(array $rows, bool $apply = false): array
    {
        return DB::transaction(function () use ($rows, $apply) {
            $known = Tour::whereIn('slug', array_column($rows, 'slug'))->pluck('slug')->flip()->all();
            $result = ['new' => [], 'skip' => []];
            foreach ($rows as $row) {
                $slug = $row['slug'];
                if (isset($known[$slug])) {
                    $result['skip'][] = $slug;

                    continue;
                }
                $known[$slug] = true;
                $result['new'][] = $slug;
                if ($apply) {
                    $tour = new Tour($row);
                    $tour->is_active = false;
                    $tour->save();
                }
            }

            return $result;
        });
    }

    private static function xml(string $source): array
    {
        if (str_contains($source, '<!') && preg_match('/<!DOCTYPE|<!ENTITY/i', $source)) {
            throw new InvalidArgumentException('DTD не поддерживается.');
        }
        $catalog = @simplexml_load_string($source, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        if (! $catalog || $catalog->getName() !== 'tours') {
            throw new InvalidArgumentException('Неверный XML.');
        }
        $rows = [];
        foreach ($catalog->tour as $item) {
            $slug = (string) $item->slug;
            $data = [];
            foreach (['title', 'region', 'badge', 'secondary_badge', 'group_size', 'start_location', 'short_description', 'price', 'sort_order'] as $field) {
                $data[$field] = (string) $item->$field;
            }
            foreach (['meta_title', 'meta_description', 'og_title', 'og_description', 'robots'] as $field) {
                $data[$field] = (string) $item->seo->$field;
            }
            foreach (['highlights', 'included', 'excluded'] as $field) {
                foreach ($item->$field->item as $entry) {
                    $data[$field][] = (string) $entry;
                }
            }
            foreach ($item->itinerary->stage as $stage) {
                $data['itinerary'][] = [
                    'day_number' => (string) $stage->time,
                    'title' => (string) $stage->title,
                    'description' => (string) $stage->description,
                ];
            }
            $rows[] = $data + [
                'slug' => $slug,
                'category' => match ((string) $item->category) {
                    'Винные и гастрономические туры' => 'wine',
                    'Горнолыжные туры', 'Горы и трекинг' => 'mountain',
                    'Городские экскурсии', 'Исторические и культурные туры' => 'oneday', default => (string) $item->category,
                },
                'daily_price' => trim((string) $item->daily_price) ?: null,
                'day_count' => trim((string) $item->day_count) ?: null,
                'price_type' => match ((string) $item->price_type) {
                    'За группу / автомобиль', 'За автомобиль' => 'vehicle', 'За человека' => 'person', 'За группу' => 'group', default => ''
                },
                'currency' => (string) $item->currency === 'GEL' ? '₾' : (string) $item->currency,
                'transport_type' => (string) $item->vehicle_type,
                'duration_days' => (string) $item->duration,
                'difficulty_level' => (string) $item->difficulty,
                'route_summary' => (string) $item->route,
                'full_description' => (string) $item->seo_description,
                'image_alt' => (string) $item->main_photo_alt,
                'map_embed_url' => (string) $item->map_url,
                'guide_role' => (string) $item->guide_description,
                'seo_keywords' => array_map('trim', explode(',', (string) $item->seo->keywords)),
            ];
        }

        return $rows;
    }
}
