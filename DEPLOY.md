# DormBook — хостингке орналастыру (InfinityFree)

InfinityFree — PHP мен MySQL-ді қолдайтын тегін хостинг. Сайт `https://АТАУ.infinityfreeapp.com` сияқты сілтемемен интернетте ашылады.

## 1. Аккаунт және хостинг ашу

1. https://www.infinityfree.com сайтына кіріп, **Sign Up** арқылы тіркеліңіз (email мен құпиясөз). Email-ге келген хатты растаңыз.
2. Client Area → **Create Account** батырмасын басыңыз.
3. **Subdomain** таңдаңыз, мысалы `dormbook-kulzhamila`. Домен ретінде `infinityfreeapp.com`-ды қалдырыңыз.
4. Аккаунт құрылғаннан кейін **Account Details** бетінде мыналар көрсетіледі: **Username** (`if0_...`), **Password**, **MySQL Hostname**. Оларды жазып алыңыз.

## 2. Дерекқор құру

1. Account Details → **Control Panel** → **MySQL Databases**.
2. **New Database** өрісіне `dormbook` деп жазып, **Create Database** басыңыз.
3. Дерекқордың толық атауы `if0_XXXXXXXX_dormbook` болып шығады.
4. Сол жерден **phpMyAdmin** ашыңыз → `dormbook` дерекқорын таңдаңыз → **Import** → `database_hosting.sql` файлын таңдап, **Go** басыңыз.

> Хостингте `database.sql` емес, **`database_hosting.sql`** файлын жүктеңіз. Тегін хостингте SQL арқылы дерекқор құруға (`CREATE DATABASE`) рұқсат жоқ.

## 3. `db.php` файлын толтыру

`db.php` ішіндегі «Хостинг» бөлігіне өз мәліметтеріңізді жазыңыз:

```php
$dbHost = "sqlXXX.infinityfree.com";   // MySQL Hostname
$dbName = "if0_XXXXXXXX_dormbook";     // MySQL Database Name
$dbUser = "if0_XXXXXXXX";              // MySQL Username
$dbPass = "ХОСТИНГ_ҚҰПИЯСӨЗІ";         // Account Details-тегі Password
```

Компьютердегі XAMPP-қа арналған баптау өзгермейді: сайт өзі `localhost` па, хостинг пе, соны анықтайды.

## 4. Файлдарды жүктеу

1. Account Details → **File Manager** → **htdocs** бумасын ашыңыз.
2. Ішіндегі әдепкі `index2.html` файлын өшіріңіз.
3. **Upload** арқылы жоба файлдарын `htdocs` ішіне жүктеңіз: барлық `.php` файлдары, `style.css`, `script.js`, `er-diagram.png` және `uploads` бумасы (ішіндегі `.htaccess` файлымен).
4. `.git`, `screenshots`, `database.sql` файлдарын жүктеудің қажеті жоқ.

## 5. Тексеру

1. `https://АТАУ.infinityfreeapp.com` сілтемесін ашыңыз. Жаңа аккаунттың сілтемесі бірнеше минуттан кейін ғана жұмыс істей бастайды.
2. Әкімші (`admin@dormbook.kz` / `admin12345`) және студент (`dana@mail.kz` / `12345678`) ретінде кіріп көріңіз.
3. Бөлме брондап, пікір қалдырып, жеке кабинетте құжат жүктеп көріңіз.
4. `https://АТАУ.infinityfreeapp.com/uploads/` ашылмауы керек (403) — құжаттар жабық.

## Жиі кездесетін қателер

| Қате | Себебі және шешімі |
|---|---|
| «Дерекқорға қосылу мүмкін болмады» | `db.php` ішіндегі хост, атау, пайдаланушы немесе құпиясөз қате. Account Details бетімен салыстырыңыз. |
| `#1044 Access denied` импорт кезінде | `database.sql` жүктелген. Оның орнына `database_hosting.sql` файлын жүктеңіз. |
| Сайт ашылмайды, «This domain is not yet active» | Жаңа доменнің іске қосылуы бірнеше минуттан 72 сағатқа дейін созылуы мүмкін. |
| Ақ бет немесе 500 қате | Бір файл жүктелмей қалған (мысалы, `security.php`). File Manager-де бәрі бар екенін тексеріңіз. |
