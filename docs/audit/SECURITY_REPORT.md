# უსაფრთხოება — ნაწილობრივი შეფასება

- P1, დასაზუსტებელი. back/app/Models/User.php-ში canAccessPanel ყველა User-ისთვის true-ს აბრუნებს. სტუმრებს ავტორიზაცია მოეთხოვებათ. არ დადასტურებულა, რომ ცხრილი არაადმინისტრატორებს შეიცავს. წვდომის წესების შეცვლამდე დააზუსტეთ ანგარიშების დანიშნულება და შეამოწმეთ უფლებები სატესტო როლებით, რათა არსებული ადმინისტრატორები არ დაიბლოკონ.
- ლოკალურად curl -X POST -d '{}' http://127.0.0.1:3101/api/revalidate → 401. განაცხადის მარშრუტზე წერია throttle:10,1. რეალური პროქსის უკან ლიმიტი არ გაზომილა.
- PHPUnit-ში HtmlSecurityTest, CacheSecurityTest, ProfileTest და TelegramBotTest გავიდა. ტესტის ბრძანება მოცემულია FUNCTIONAL_TEST_REPORT.md-ში. გარე სერვისების საწარმოო კონფიგურაცია არ შემოწმებულა.
- P2, გამოსწორებული. არასწორი კალენდარული თარიღი წყვეტდა ბექაპების აღრიცხვას. ახლა ჩანაწერი დაცულად ითვლება. იხილეთ DEVOPS_REPORT.md.

სრული უსაფრთხოების დასკვნისთვის დარჩა უფლებების მატრიცა, რეალური სერვერის პარამეტრების ავტორიზებული განხილვა და ახალი ვერსიის CI სკანების შედეგები.

## დამოკიდებულებები და ანგარიშები — 2027-01-02 UTC

9cf4d87-ის frontend იმიჯზე GitHub Actions-ის Scan published image ნაბიჯი დასრულდა კოდით 1. დეტალური ლოგის მისამართზე productionresultssa17.blob.core.windows.net პროქსიმ დააბრუნა 403. მიზეზი დაუდასტურებელია. backend-ის იმიჯის შემოწმება წარმატებულია.

- front-ში npm audit --omit=dev აჩვენებდა 0-ს, სრული npm audit კი ერთ მაღალ და ორ საშუალო პრობლემას. Dockerfile საბოლოო იმიჯში მთლიან node_modules-ს აკოპირებს. bc89b0c-ში npm audit fix --package-lock-only --ignore-scripts-ით განახლდა js-yaml, minimatch და @isaacs/nonrecursive-glob-match. ახალ ასლში npm ci, npm audit, tsc --noEmit, npm run lint და npm run build წარმატებულია. npm audit → 0. CHROME_PATH=/usr/bin/chromium node deploy/qa/public-pages.cjs ლოკალურ 3103 პორტზე → 6/6. ეს არ ცვლის Docker იმიჯის განმეორებით სკანირებას.
- back-ში composer audit --locked პროქსიმ დაბლოკა. Packagist-ის ოფიციალური p2 მეტამონაცემების security-advisories დიაპაზონები Composer Semver-ით შევადარეთ 152 ჩაკეტილ ვერსიას. 4746e5e-მდე 5 დამთხვევა, შემდეგ 0. composer update livewire/livewire nette/php-generator openspout/openspout --minimal-changes --no-install --no-scripts → შესაბამისად 4.4.14, 4.2.7, 4.33.3. composer install --prefer-dist --no-interaction და PHPUnit წარმატებულია. ეს შედარება იმ მომენტის მეტამონაცემებს ეფუძნება.
- php artisan route:list --json აჩვენებს admin/login და admin/profile მარშრუტებს. საჯარო რეგისტრაცია ვერ მოიძებნა. deploy/vps/first-start.sh იყენებს make:filament-user-ს. canAccessPanel-ის საერთო დაშვება მისაღებია მხოლოდ მაშინ, თუ ყველა ანგარიში ადმინისტრატორისაა. ADMIN_REQUIRE_MFA კონფიგურირებადია. რეალური ანგარიშები და MFA-ს მდგომარეობა არ შემოწმებულა. უფლებები არ შეცვლილა.

## GitHub-ის განმეორებითი სკანირება — b2afea2

GitHub-ის REST API-ით შემოწმდა ატვირთული b2afea2d633684a2859164b8d957abc988f0d334. [Frontend Security Scan](https://github.com/vazhap519/shaloapp/actions/runs/53255329136/job/164923362691) და [Backend Security Scan](https://github.com/vazhap519/shaloapp/actions/runs/53255329136/job/164923362763) წარმატებულია. ორივე მოწმდება გამოქვეყნებულ SHA-ით მონიშნულ Docker იმიჯზე. Trivy-ის HIGH და CRITICAL ფილტრი და შეცდომის კოდი 1 შენარჩუნებულია. 9cf4d87-ის ლოგი მიუწვდომელი დარჩა, ამიტომ კონკრეტული პაკეტის დასახელება ძველი ჩავარდნის მიზეზად ვერ დასტურდება.
