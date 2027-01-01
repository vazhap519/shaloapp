# SEO — ნაწილობრივ შემოწმებული

P2. /videos-ს ჰქონდა canonical, მაგრამ sitemap-ის სტატიკურ სიაში აკლდა. c5c5702 ამატებს მას. ლოკალური სატესტო კატალოგით node deploy/qa/metadata.mjs → 15 უნიკალური URL. /videos, /blog, /contacts და /tours/test0 ხელმისაწვდომია შესაბამისი canonical-ით. /saved მონიშნულია noindex-ით და რუკაში არ არის. robots.txt მიუთითებს რუკაზე. უცნობ გვერდზე მივიღეთ 404. curl -I http://127.0.0.1:3101/tours → 308 /#tours.

HTML ენაა ru. ტურის კოდი ქმნის TouristTrip გრაფს. სხვა ენების რეალური მისამართები არ დადასტურდა, ამიტომ hreflang არ დაგვიმატებია. საჭიროა რეალური კატალოგის URL-ების, შეფასებების წყაროს, JSON-LD-ის, Open Graph-ისა და Search Console-ის გადამოწმება.
