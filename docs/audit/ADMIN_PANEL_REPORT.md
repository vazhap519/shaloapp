# Filament 5.12.3 — ნაწილობრივ შემოწმებული

ლოკალურ API-ზე curl -sS -o /dev/null -w '%{http_code}' ბრძანებით /admin → 302, /admin/login → 200. PHPUnit-ში გავიდა FilamentAdminTest, ProfileTest, ImageConversionTest და DailyPricingTest. 66b0834 ამატებს InquiryWorkflowTest-ს. სტუმარი გადამისამართდა შესვლაზე, ავტორიზებულმა სატესტო მომხმარებელმა Livewire-ით შეცვალა სტატუსი new → in_progress, კონტაქტი უცვლელი დარჩა და ისტორიაში ერთი ჩანაწერი შეიქმნა.

რეალური ანგარიშით შესვლა არ შესრულებულა. დასაზუსტებელია უფლებების მოდელი. დარჩა სრული CRUD, მედიის მუდმივი საცავი, ძიება და გვერდებად დაყოფა სხვადასხვა როლისთვის.
