# Shalo Tours — განახლების ინსტრუქცია

ეს ბრძანებები სერვერზე არ გაშვებულა. გამოიყენე მხოლოდ განახლების დაგეგმილ დროს, მას შემდეგ რაც ორივე დომენი მხოლოდ შენს IP-ს აბრუნებს. ახალი ინსტალაციის სკრიპტი არსებულ სერვერზე აღარ გაუშვა. ბრძანებები გათვლილია /opt/shaloapp-ზე და უკვე გამართულ Docker Compose-ზე. შეცდომისას შეჩერდი. გათვალისწინებულია მოკლე წყვეტა.

## 1. ვერსიისა და ბექაპის შემოწმება

გაუშვი ცალკე Bash სესიაში. ჯერ მიანიჭე RELEASE_SHA ცვლადს შემოწმებული კომიტის სრული SHA. შეინახე წინა ვერსიის SHA და ბექაპის მისამართი. პირველ განახლებაზე სკრიპტები ახალ ვერსიაშია, ამიტომ ჯერ ვამზადებთ ცალკე ასლს. შეინახე ორივე .env და განსაკუთრებით APP_KEY დაცულ, დაშიფრულ საცავში. ბექაპში ისინი არ შედის.

```bash
set -euo pipefail
cd /opt/shaloapp
test "$(git branch --show-current)" = improvement/full-audit
test -z "$(git status --porcelain)"
old=$(git rev-parse HEAD)
echo "$old"
git fetch origin improvement/full-audit
[[ ${RELEASE_SHA:-} =~ ^[a-f0-9]{40}$ ]]
new=$(git rev-parse "$RELEASE_SHA^{commit}")
git merge-base --is-ancestor "$old" "$new"
git merge-base --is-ancestor "$new" origin/improvement/full-audit
git diff --stat "$old" "$new"
df -h /
docker compose ps
snapshot=$(bash -c "$(git show "$new:deploy/vps/backup.sh")" deploy/vps/backup.sh)
echo "$snapshot"
git show "$new:deploy/vps/verify-restore.sh" | bash -s -- "$snapshot"
```

გააგრძელე მხოლოდ RESTORE_OK-ის შემდეგ. შეადარე ჩანაწერებისა და ფაილების რაოდენობები. თუ ამ დროს ფოტოებს ცვლიან, ბაზისა და ფაილების ასლები შესაძლოა ერთმანეთს არ დაემთხვეს. გადმოიტანე დაშიფრული ასლი სხვა საცავშიც.

## 2. განახლება

იმავე სესიაში ჯერ შეინახე გაშვებული იმიჯები. ეს ნაბიჯები გათვლილია shaloweb პროექტის ნაგულისხმევ სახელებზე.

```bash
for service in back worker front; do
  docker image tag "$(docker inspect -f '{{.Image}}' "$(docker compose ps -q "$service")")" "shaloweb-$service:before-$old"
done
git merge --ff-only "$new"
docker compose config -q
docker compose build back worker front
docker compose run --rm --no-deps back php artisan migrate --force
docker compose up -d --no-deps --no-build --force-recreate back worker front
for folder in css fonts js; do
  if docker compose exec -T back test -d "/var/www/html/public/$folder"; then
    docker compose cp "back:/var/www/html/public/$folder" deploy/vps/static/
  fi
done
docker compose restart nginx
docker compose exec -T nginx nginx -t
docker compose ps
bash deploy/vps/monitor.sh
for url in https://shalotours.ge/ https://www.shalotours.ge/ https://shalotours.ge/admin/login https://shalotours.ge/api/v1/settings; do
  curl -fsSL --max-time 20 -o /dev/null -w '%{http_code} %{url_effective}\n' "$url"
done
```

ადმინისტრირების პანელში გადაამოწმე კონტაქტები და შეინახე პარამეტრები ქეშის გასაახლებლად. მხოლოდ ზუსტად დამთხვევადი საწყისი მნიშვნელობები იცვლება. ცალკე გადაამოწმე WhatsApp. დაამატე დამტკიცებული ტურები, ფასები, ფოტოები, აღწერები, რუკები და თარიღები. თავისუფალი თარიღის არჩევა ადგილს ავტომატურად არ ჯავშნის.

## 3. Gmail და 2FA

Google-ის ანგარიშზე ჩართე ორსაფეხურიანი დადასტურება და შექმენი [აპის პაროლი](https://support.google.com/mail/answer/185833), თუ ანგარიშისთვის ხელმისაწვდომია. [SMTP პარამეტრები](https://support.google.com/a/answer/176600). back/.env-ში არსებული შესაბამისი სტრიქონები შეცვალე. საიდუმლო შეიტანე მხოლოდ სერვერზე რედაქტორით.

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=shalvatsikarishvili8@gmail.com
MAIL_FROM_ADDRESS=shalvatsikarishvili8@gmail.com
MAIL_PASSWORD="<Google-ის აპის პაროლი>"
MAIL_SEND_RECEIPTS=true
```

ყოველი ცვლილების შემდეგ გაუშვი შემდეგი ბრძანებები და ხელახლა შეინახე საიტის პარამეტრები.

```bash
docker compose up -d --no-deps --no-build --force-recreate back worker
docker compose restart nginx
docker compose exec -T back php artisan queue:failed
```

საკუთარი მისამართით შეამოწმე განაცხადის მიღება და ადმინისტრატორის შეტყობინება. თუ გაგზავნას არ რთავ, დატოვე MAIL_MAILER=array და MAIL_SEND_RECEIPTS=false.

[Filament-ის ინსტრუქცია](https://filamentphp.com/docs/5.x/users/multi-factor-authentication). დადასტურებული HTTPS-ით გახსენი /admin/profile. მიაბი ავთენტიკატორი, შეინახე აღდგენის კოდები ცალკე. მოქმედი სესიის დახურვამდე გადაამოწმე შესვლა სხვა ფანჯარაში. ყველა ადმინისტრატორის მზადყოფნის შემდეგ მიუთითე ADMIN_REQUIRE_MFA=true back/.env-ში და ხელახლა შექმენი back და worker ზემოთ მითითებული ბრძანებებით.

## 4. განრიგი და მონიტორინგი

```bash
bash deploy/vps/install-timers.sh
systemctl list-timers 'shaloweb-*'
journalctl -u shaloweb-backup -u shaloweb-monitor -n 60
```

ბექაპი ყოველდღე 03:30-ზე სერვერის დროით, მონიტორინგი 5 წუთში ერთხელ. ასლები /var/backups/shaloweb-ში გროვდება. ავტომატური წაშლა და გარე შეტყობინებები გამორთულია. აკონტროლე დისკი. PostgreSQL-ის შემოწმება ხედავს იმ მომენტში ერთ წამზე მეტხანს აქტიურ მოთხოვნებს. მოკლე შეფერხებები შეიძლება გამოტოვოს.

## 5. კოდის წინა ვერსიაზე დაბრუნება

მხოლოდ თუ წინა ვერსია თავსებადია ახალ სქემასთან და ჯერ არ ჩაგირთავს 2FA. გაითვალისწინე ძველი ვერსიის შეზღუდვები. შეაჩერე ახალი განაცხადების მიღება და გადაამოწმე, რომ რიგში აღარ არის ახალი ტიპის დავალებები. აღადგინე წინა .env პარამეტრები, შეინარჩუნე APP_KEY. გამოიყენე შენახული old მნიშვნელობა იმავე სესიიდან.

```bash
test -n "$old"
for service in back worker front; do
  docker image inspect "shaloweb-$service:before-$old" >/dev/null
done
for service in back worker front; do
  docker image tag "shaloweb-$service:before-$old" "shaloweb-$service:latest"
done
docker compose up -d --no-deps --no-build --force-recreate back worker front
docker compose restart nginx
docker compose ps
```

ეს ცვლის გაშვებულ იმიჯებს. Git რჩება ახალ ვერსიაზე. გაიმეორე სტატიკური ფაილების კოპირება და HTTPS შემოწმება. მონაცემების შესანარჩუნებლად არ გამოიყენო migrate:fresh, migrate:rollback ან down -v.

Google Search Console-ისა და Yandex Webmaster-ის HTML ვერიფიკაციის კოდები მიღების შემდეგ შეიყვანე პარამეტრებში შესაბამის ველებში. გამოიყენე მხოლოდ content მნიშვნელობა. გადაამოწმე /sitemap.xml და მიმართე ინდექსაციისთვის.