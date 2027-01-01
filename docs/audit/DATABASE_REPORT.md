# მონაცემები — ნაწილობრივ შემოწმებული

ცალკე database/cloud.sqlite ბაზაზე php artisan migrate --no-interaction წარმატებით დასრულდა. განმეორებით მივიღეთ Nothing to migrate. მხოლოდ ახალ ლოკალურ ბაზაზე გაიშვა php artisan db:seed --class=SettingSeeder და php artisan db:seed --class=TourSeeder. curl -fsS http://127.0.0.1:8102/api/v1/tours | jq '[.data|length,(map(.slug)|unique|length)]' → [6,6].

სატესტო SettingSeeder აბრუნებს GeoTours-ს, ხოლო საიტის სარეზერვო კონფიგურაცია ShaloTours-ს. რეალური ბრენდის, ფასების, ადგილების, მარშრუტებისა და ფოტოების დასადასტურებლად საჭიროა დამტკიცებული კატალოგი. არსებული ბაზის თავზე ეს სიდერები არ გაუშვათ, იყენებენ updateOrCreate-ს. PostgreSQL-ის რეალური ჩანაწერები არ წაკითხულა და არ შეცვლილა.
