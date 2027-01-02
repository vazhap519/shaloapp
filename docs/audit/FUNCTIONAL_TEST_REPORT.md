# ფუნქციური ტესტები

Debian 13, Node 24.22.3 (GitHub CI იყენებს Node 22-ს), Next 16.4.6, React 19.3.0. ბრძანებები პროექტის ძირიდან, თუ სხვა ადგილი არ არის მითითებული.

- front-ში npm ci --cache /workspace/scratch/npm --no-audit --no-fund წარმატებულია. ახალი lock ფაილის ცალკე ინსტალაციამ 361 პაკეტი დააყენა. node_modules/.bin/tsc --noEmit და npm run lint დასრულდა კოდით 0.
- ცალკე ტერმინალში node deploy/qa/tour-fixtures.cjs. curl -fsS http://127.0.0.1:8101/tours → სამი სატესტო ტური. front-ში NEXT_PUBLIC_SITE_URL=http://127.0.0.1:3101 NEXT_PUBLIC_API_URL=/api/v1 API_INTERNAL_URL=http://127.0.0.1:8101 npm run build → წარმატებული. შემდეგ API_INTERNAL_URL=http://127.0.0.1:8101 node node_modules/next/dist/bin/next start -H 127.0.0.1 -p 3101.
- CHROME_PATH=/usr/bin/chromium node deploy/qa/tour-journey.cjs → წარმატებული სიგანეებზე 320, 390, 768, 844 და 1440. შემოწმდა ძიება, დახარისხება, ფილტრები, გაზიარება, რჩეულები, ფორმები და ჰორიზონტალური გადაცდენა.
- CHROME_PATH=/usr/bin/chromium node deploy/qa/public-pages.cjs → ექვსივე გვერდი გავიდა. სათაურები განსხვავებულია, თითო გვერდზე ერთი H1, სურათებს აქვთ alt ატრიბუტი, ხილულ ღილაკებს აქვთ სახელი. მთავარ გვერდზე ორივე შრიფტი იტვირთება. ეს არ არის WCAG-ის სრული შეფასება.
- back-ში docker run --rm -v "$PWD:/app" -w /app shalo-php php vendor/phpunit/phpunit/phpunit --testdox → PHP 8.4.29, PHPUnit 12.5.45, SQLite :memory:. საწყისი 64 ტესტი და 435 შემოწმება. საბოლოო 65 ტესტი და 444 შემოწმება, ყველა წარმატებული.
- ცალკე გაშვებული Laravel-ის API-ით NEXT_PUBLIC_API_URL და API_INTERNAL_URL მიეთითა http://127.0.0.1:8102/api/v1-ზე. front-ში npm run dev -- --hostname 127.0.0.1 --port 3000. curl -fsS http://127.0.0.1:3000/ → 200, HTML შეიცავს კატალოგის ყაზბეგის ტურის ბმულს.

Firefox, WebKit, ცალკე React კომპონენტების ტესტები და სრული საწარმოო სტეკი არ გაშვებულა.

## 2027-01-02 UTC — ლოკალური განმეორებითი ტესტი

e56f66a-ზე PHP 8.4.29, იზოლირებული SQLite, გარე ქსელის გარეშე php vendor/bin/phpunit → 67/67, 448 შემოწმება. ახალი frontend lock-ით ლოკალურად გაიარა აწყობამ და ექვსმა საჯარო გვერდმა. PostgreSQL/Redis/Mailpit-ის შედეგები იხილეთ BOOKING_FLOW_REPORT.md-ში. GitHub CI ცალკე SHA-ს, 9cf4d87-ს ეხება.

## 030257c — კონტრასტი და რეგრესია

- P2. ღია მწვანე ღილაკზე თეთრი ტექსტის კონტრასტი იყო 1.98:1, ღია ფონზე მწვანე ტექსტისა 3.46:1. ასევე დაფიქსირდა VK ნიშნის პრობლემა. ცვლილებამ გაამუქა მესენჯერებისა და გაზიარების ღილაკების ფერები.
- Chromium, 390×900 და 1440×900, ექვსი გვერდი. CHROME_PATH=/usr/bin/chromium QA_PORT=3103 node deploy/qa/contrast.cjs ძველ სატესტო აწყობაზე → 24 შემთხვევა. QA_PORT=3115-ზე ახალი აწყობით → 0. გამოყენებულია axe-core 4.14.1 და playwright-core, ინსტალაცია CI-ის დროებით კატალოგში. ეს დასკვნა მხოლოდ იმ ელემენტებს ეხება, რომელთა ავტომატური შეფასებაც შესაძლებელი იყო.
- იზოლირებულ frontend ასლში npm ci, tsc --noEmit, npm run lint და npm run build → წარმატებული. CHROME_PATH=/usr/bin/chromium node deploy/qa/tour-journey.cjs სცენარი გაეშვა დროებითი ასლით 3115 პორტზე, გაზიარების მისამართის თავდაპირველი 3101 პორტის შენარჩუნებით. 390, 1440, 320, 768 და 844 პიქსელზე ყველა სცენარი გავიდა.

Firefox ESR 153.9 და WebKitGTK 2.54.5 შემოწმდა ცალკე Debian კონტეინერში, გარე ქსელის გარეშე. Playwright-ის ბრაუზერების ჩამოტვირთვა 403-ით დაიბლოკა. გამოყენებულია Debian-ის ხელმოწერილი პაკეტები, Firefox WebDriver BiDi და WebKitWebDriver. დროებითი ბრძანება node /engines.mjs ამოწმებდა ლოკალურ Next.js აწყობას სატესტო კატალოგით. ორივე ძრავზე ექვსივე გვერდს ჰქონდა ერთი H1, შევსებული სათაური, ეკრანში ჩატეული შინაარსი და სურათების alt ატრიბუტები. ტურის ფორმაზე გაგზავნის ღილაკი გააქტიურდა. ამ ორ ძრავზე განაცხადის გაგზავნა არ შემოწმებულა.
