# Install on a new laptop

These steps set up the Creator video desk from GitHub on 64-bit Windows 10 or 11. For Mac or Linux, see [below](#mac-or-linux). You do not need XAMPP, MySQL or Node.

## 1. Install two programs

- [Git](https://git-scm.com/download/win)
- [Microsoft Visual C++ Redistributable (x64)](https://aka.ms/vs/17/release/vc_redist.x64.exe), which PHP needs. If it says it is already installed, carry on.

## 2. Download the project

Open PowerShell in the folder where you keep projects, and run:

```powershell
git clone https://github.com/sunil-anuragi/video_desk.git
cd video_desk
```

## 3. Add PHP and Composer

They are not stored on GitHub. Paste this into the same PowerShell window. It puts both inside the project's `php` folder and changes nothing else on the laptop.

```powershell
$ProgressPreference = 'SilentlyContinue'
[Net.ServicePointManager]::SecurityProtocol = 'Tls12'
Invoke-WebRequest -UseBasicParsing https://windows.php.net/downloads/releases/latest/php-8.4-nts-Win32-vs17-x64-latest.zip -OutFile php.zip
Expand-Archive php.zip php
Remove-Item php.zip
(Get-Content php\php.ini-development) -replace '^;(extension_dir = "ext")', '$1' -replace '^;(extension=(curl|fileinfo|intl|mbstring|openssl|pdo_sqlite|sqlite3|zip))\s*$', '$1' | Set-Content php\php.ini -Encoding ascii
Invoke-WebRequest -UseBasicParsing https://getcomposer.org/download/latest-stable/composer.phar -OutFile php\composer.phar
```

Check it:

```powershell
.\php\php.exe -v
```

It should print `PHP 8.4` and a version number.

## 4. Start the app

```powershell
.\start.bat
```

The first start needs the internet and can take a few minutes. It downloads the libraries, creates the `.env` settings file, and makes the database with demo data. Then the browser opens http://127.0.0.1:8000.

After this, double-click `start.bat` whenever you want to run the app. Close its window to stop it.

## 5. Sign in

- **Desk, Meta or pay team:** use the buttons on the start page.
- **Creator:** choose **I am a creator** and create an account.

The [README](README.md) has a tour of the app.

## Bring your data from the old laptop

GitHub has the code only. A new install starts with demo data. To keep your own accounts and videos, close the app on both laptops, then copy these to the same places on the new one:

| Copy | What it holds |
|---|---|
| `database\database.sqlite` | Creators, videos, payments and sign-ins |
| `storage\app\private\creator-videos\` | Uploaded video files, if there are any |

If the old laptop has a `database.sqlite-wal` file next to the database, copy that too. If the new laptop has `database.sqlite-wal` or `database.sqlite-shm` files of its own, delete them before you copy.

Then update the database, in case the code is newer than your data:

```powershell
.\php\php.exe artisan migrate --force
```

## Get later updates

Close the app, then run:

```powershell
git pull
.\php\php.exe php\composer.phar install
.\php\php.exe artisan migrate --force
```

## If something goes wrong

| Problem | Fix |
|---|---|
| `VCRUNTIME140.dll` is missing | Install the Visual C++ Redistributable from step 1. |
| `could not find driver` | PHP's SQLite extension is off. Run the `php.ini` line from step 3 again. |
| `Failed to listen on 127.0.0.1:8000` | The app is already running, or another program uses port 8000. Close it and try again. |
| A page keeps loading, or says `database is locked` | Close DB Browser for SQLite, or save your changes in it, then refresh. |
| Setup stopped halfway while making the demo data | Delete `database\database.sqlite` and run `start.bat` again. Only do this on a new install, because it erases the data. |

## Mac or Linux

Install Git, Composer, and PHP 8.3 or newer with the SQLite extension. Then run:

```sh
git clone https://github.com/sunil-anuragi/video_desk.git
cd video_desk
sh start.sh
```
