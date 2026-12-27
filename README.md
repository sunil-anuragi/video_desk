# Creator video desk

Takes a video from the day it comes in to the day its creator is paid. Built with Laravel 13 and SQLite. All data is made up. The thinking behind it is in [PLAN.md](PLAN.md).

## Run it

**Windows:** double-click `start.bat`.

**Mac or Linux:** run `sh start.sh`.

Then open http://127.0.0.1:8000. The first start makes the demo data, which takes a few seconds.

**New laptop?** Follow [INSTALL.md](INSTALL.md).

You need PHP 8.3 or newer with the SQLite extension, and Composer if there is no `vendor` folder. If this copy has a `php` folder, Windows needs nothing else. Node is not used.

## Try the whole journey

1. Choose **Open the desk**. You see last week's top 20%. Press **Yes** on a few videos.
2. Open **Meta team**. Older approvals come first, so yours are at the end of **New**. Name a campaign and press **Ads started**.
3. Open **Pay**. Tick some creators, type any bank reference, and press **Mark as paid**.

To follow a video of your own:

1. On the start page, choose **I am a creator** and create an account. Send a short video or a link. (From the desk, **Creators** also has every creator's send page.)
2. Go back to the start page, choose **Open the desk**, and open **Videos**. Yours is at the top. Under **Enter numbers by hand**, give it 9000000 views, 80% and 900000 likes.
3. Press **Skip ahead one week** in the blue strip. The week is ranked, and your video is number 1.

**Start over** puts everything back. To see what the other teams see, sign out and choose the Meta or pay team. With email sign in, the accounts are `desk@example.com`, `meta@example.com` and `pay@example.com`, all with the password `password`.

## Where things are

| Step | Code |
|---|---|
| 1, 2. Send and save | `app/Http/Controllers/SendController.php` |
| 3. Post to the channel | `app/Jobs/PostVideo.php`, `app/Channel/` |
| 4. Measure and rank | `app/Services/Numbers.php`, `app/Services/Ranking.php` |
| 5, 6. Review and decide | `app/Http/Controllers/ReviewController.php`, `app/Services/Decisions.php` |
| 7. Pay | `app/Services/Payroll.php` |
| Demo data | `app/Services/DemoWorld.php` |

The 20%, the 72 hours and the score weights are in `config/desk.php`.

Data is in `database/database.sqlite`. Uploaded files are in `storage/app/private/creator-videos`. **Start over** erases both.

## Tests

```
php artisan test
```

They cover the 20% cut, the 72-hour wait, double clicks, double pay, undo, access rules, and one video's full journey from send page to paid.

## Going live

- Write a class that implements `App\Channel\DumpingChannel` for the real channel, and bind it in `AppServiceProvider`.
- Set `DESK_DEMO=false`. This uses the real date and removes one-click sign in, "Skip ahead" and "Start over". Do not run the demo seeder; add your own staff and creators.
- Set `APP_ENV=production` and `APP_DEBUG=false`, and use a proper web server.
- Set `QUEUE_CONNECTION=database`, run `php artisan queue:work`, and run `php artisan schedule:run` every minute.
