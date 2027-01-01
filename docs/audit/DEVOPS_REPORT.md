# ინფრასტრუქტურა — ნაწილობრივ შემოწმებული

Docker 29.9.2. DB_PASSWORD=ci-only REVALIDATE_SECRET=ci-only docker compose -f docker-compose.prod.yml config --quiet → 0. იმავე ცვლადებით config --format json და CI-ის jq პირობა → true. worker-ს აქვს queue:work, backend-ის გარემო და Redis-ის მზადყოფნის პირობა. deploy/vps/compose.yml იყენებს SHA-ით დაფიქსირებულ იმიჯებს. სრული VPS სტეკი არ გაშვებულა.

ლოკალური shalo-php შეიქმნა Debian trixie-სა და Composer 2-ზე, სისტემის სანდო CA ფაილით. composer install --no-interaction --prefer-dist --no-progress → 152 პაკეტი. php artisan serve --host=0.0.0.0 --port=8102 კონტეინერიდან მხოლოდ ლოკალურ ინტერფეისზე გამოქვეყნდა. curl -fsS http://127.0.0.1:8102/up → 200.

python3 deploy/qa/retention-test.py → 8da1bba-მდე 30 თებერვლის დამუშავებისას ValueError, შემდეგ ერთი ტესტი წარმატებული. სცენარი დროებით საქაღალდეში ტოვებს სწორ ასლს სიაში და არასწორს იცავს. რეალური ასლები არ შეხებია. აღდგენის პრაქტიკული ცდა დარჩენილია.
