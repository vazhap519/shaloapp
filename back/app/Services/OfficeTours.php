<?php

namespace App\Services;

use App\Models\Tour;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Str;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\XLSX\Reader;
use ZipArchive;

final class OfficeTours
{
    private const HEADERS = [
        'название' => 'title', 'название тура' => 'title', 'url' => 'slug', 'категория' => 'category',
        'длительность' => 'duration_days', 'цена' => 'price', 'стоимость' => 'price', 'тип цены' => 'price_type',
        'краткое описание' => 'short_description', 'описание' => 'full_description', 'полное описание' => 'full_description',
        'регион' => 'region', 'валюта' => 'currency', 'маршрут' => 'route_summary', 'место старта' => 'start_location',
        'включено' => 'included', 'не включено' => 'excluded', 'размер группы' => 'group_size',
    ];

    public static function read(string $path, string $ext): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new InvalidArgumentException('Документ повреждён или защищён паролем.');
        }
        try {
            $size = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $size += $zip->statIndex($i)['size'];
                if ($size > 32 * 1024 * 1024) {
                    throw new InvalidArgumentException('Документ слишком большой. Уберите фотографии или разделите таблицу.');
                }
            }
            if ($ext === 'docx') {
                return self::word($zip->getFromName('word/document.xml') ?: '');
            }
            $reader = new Reader;
            $reader->open($path);
            try {
                $rows = [];
                foreach ($reader->getSheetIterator() as $sheet) {
                    $header = [];
                    foreach ($sheet->getRowIterator() as $row) {
                        foreach ($row->getCells() as $cell) {
                            if ($cell instanceof FormulaCell) {
                                throw new InvalidArgumentException('Замените формулы в Excel их значениями.');
                            }
                        }
                        self::append($rows, $header, $row->toArray());
                    }
                }

                return $rows;
            } finally {
                $reader->close();
            }
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new InvalidArgumentException('Проверьте формат документа и таблицу туров.', 0, $e);
        } finally {
            $zip->close();
        }
    }

    private static function word(string $xml): array
    {
        $doc = new DOMDocument;
        if (! $xml || strlen($xml) > 5000000 || str_contains($xml, '<!DOCTYPE') || ! @$doc->loadXML($xml, LIBXML_NONET) || $doc->doctype) {
            throw new InvalidArgumentException('Некорректный DOCX.');
        }
        $xpath = new DOMXPath($doc);
        $xpath->registerNamespace('w', $doc->documentElement->namespaceURI);
        $rows = [];
        foreach ($xpath->query('//w:body/w:tbl') as $table) {
            $header = [];
            foreach ($xpath->query('./w:tr', $table) as $tr) {
                $values = [];
                foreach ($xpath->query('./w:tc', $tr) as $cell) {
                    $paragraphs = [];
                    foreach ($xpath->query('./w:p', $cell) as $p) {
                        $paragraphs[] = $p->textContent;
                    }
                    $values[] = implode("\n", $paragraphs);
                }
                self::append($rows, $header, $values);
            }
        }
        if (! $rows) {
            throw new InvalidArgumentException('Добавьте таблицу с заголовками и турами в Word.');
        }

        return $rows;
    }

    private static function append(array &$rows, array &$header, array $values): void
    {
        $data = [];
        $first = ! $header;
        foreach ($values as $i => $value) {
            if (! is_scalar($value) && $value !== null) {
                throw new InvalidArgumentException('Используйте текст и числа без формул.');
            }
            $value = trim((string) $value);
            if ($value === '') {
                continue;
            }
            if ($first) {
                $key = mb_strtolower($value);
                $key = self::HEADERS[$key] ?? $key;
                if (in_array($key, $header, true) || ! in_array($key, (new Tour)->getFillable(), true)) {
                    throw new InvalidArgumentException('Неверный или повторный заголовок в столбце '.($i + 1));
                }
                $header[$i] = $key;

                continue;
            }
            $key = $header[$i] ?? throw new InvalidArgumentException('В таблице пропущен заголовок.');
            $data[$key] = match ($key) {
                'category' => match (mb_strtolower($value)) {
                    'однодневный' => 'oneday','многодневный' => 'multiday','винный и гастро' => 'wine','горы и трекинг' => 'mountain',default => $value,
                },
                'price_type' => match (mb_strtolower($value)) {
                    'за человека' => 'person','за группу' => 'group','за автомобиль' => 'vehicle',default => $value,
                },
                'price','daily_price' => str_replace([' ', ',', '₾'], ['', '.', ''], $value),
                'included','excluded','highlights','seo_keywords','available_dates' => preg_split('/\s*[;\n]\s*/u', $value, -1, PREG_SPLIT_NO_EMPTY),
                'vehicle_options','itinerary' => json_decode($value, true) ?? throw new InvalidArgumentException('Ожидается JSON в '.$key),
                default => $value,
            };
        }
        if (! $data) {
            return;
        }
        $data['slug'] ??= Str::slug($data['title'] ?? '', '-', 'ru');
        $data['currency'] ??= '₾';
        $data['full_description'] ??= $data['short_description'] ?? '';
        $rows[] = $data;
    }
}
