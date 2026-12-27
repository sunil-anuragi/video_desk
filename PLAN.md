# The creator video desk: plan

One app takes a video from the day it comes in to the day the creator gets paid. A small working version comes with this plan. It covers all seven steps and runs on made-up data.

## The size of the job

- 300 creators sending 2 to 3 videos each is about 750 videos a week.
- The top 20% is about 150 videos a week that someone has to watch and decide on.
- Each "Yes" creates a debt to a real person.

So two things matter most: **deciding on 150 videos must be fast, and pay must never be wrong.** Speed of the software is not a problem at this size. One Laravel app and one database are enough.

## How each step works

| Step | What happens | Why this way |
|---|---|---|
| 1. Creators send videos | Each creator has a private link. They add a file or paste a link. | 300 people do not need 300 passwords. |
| 2. Videos land in our database | The video is saved with its creator before anything else happens. | If the channel is down, no video is lost. |
| 3. Videos go to the dumping channel | A background job posts each one. A failed post stays visible with a "Try again" button. | About 107 posts a day is too many to check by hand, so failures must show themselves. |
| 4. We pick the top 20% | Each video is measured until it is 72 hours old. Then the whole week is ranked once, and the ranking is locked. | A Monday video would otherwise beat a Sunday video just by being older. |
| 5. The app shows the top 20% creators | One screen: the creators, their videos, a player, and the reasons each video scored well. | You need to see the video and the numbers together to decide. |
| 6. We click "Yes" | The video appears on the Meta team's page, and the next video opens. Y and N keys work too. | 150 decisions, one click each. |
| 7. The creator gets marked for pay | The same click records what we owe. The pay team sees one line per creator, downloads a bank list, and marks people paid. | Nobody has to remember a second step. |

## Decisions worth knowing about

**The 20% is counted in videos, not creators.** The brief says "the best 20% are selected" about videos, then "top 20% creators". I rank the videos and show the creators who made them. A creator with two winning videos appears once, with both.

**"Performs" is a mix of three numbers.** Views count for 50%, the share of people who watch to the end 30%, and likes, comments and shares 20%. Views alone reward luck. Watching to the end is a better hint that a video will hold attention as an ad. Each number is scored by how many of that week's other videos it beats, so one viral video does not distort the rest. The weights are settings, so they can be changed once we see which picks do well as ads.

**The ranking waits.** A week of videos is ranked on the Thursday after it ends. That is slower than ranking every day, but it is fair, and the desk gets one clear list a week. If fresh ads matter more than a clean weekly list, a daily list of videos that just turned 72 hours old is a small change.

**One "Yes" can only pay once.** The decision, the handoff to Meta and the debt are saved together or not at all. The database refuses a second debt for the same video, even if two people click at the same moment.

**Mistakes can be undone, up to a point.** A "Yes" can be undone until ads start or the creator is paid. Each decision, handoff and payment is recorded with a name and a time.

**The app records pay. It does not send money.** Someone still makes the bank transfer. That is the safer first version. Automatic transfers can come once the numbers have been trusted for a while.

**The fee is fixed at the moment of "Yes".** Changing a creator's rate later does not change what they were already promised.

**Each team sees its own part.** The Meta team sees approved videos. The pay team sees who is owed. Only the desk sees everything.

## What is real and what is made up

Real: sending and uploading, saving, posting jobs, retrying, ranking, deciding, the Meta page, pay records, the bank list, sign in and access rules.

Made up: the creators, the videos, the fees, and the dumping channel itself. The channel sits behind one small piece of code with two jobs, "post this video" and "give me its numbers". Going live means writing that piece for your real channel. The rest stays as it is.

## What I would do before real use

1. **Connect the real channel.** Its posting limits and the numbers it shares decide the details, so this comes first.
2. **Run one real week next to the current way of working,** and compare the picks and the pay totals.
3. **Move video files to cloud storage** and the database to MySQL or Postgres, with daily backups.
4. **Run posting in a separate background worker,** so a slow channel never slows the app.
5. **Tell people when something needs them:** the desk when a week is ranked, the Meta team when videos arrive, creators when they are selected or paid.
6. **Feed ad results back in.** Once we know which picks made good ads, the score can be tuned on facts.

I left these out of the small version because none of them changes how the seven steps feel to use.

## Questions for you

1. Is the top 20% meant to be 20% of videos, as built, or 20% of creators?
2. What is the dumping channel, and which numbers can we read from it?
3. Is pay a fixed fee per selected video, as built, or does it depend on views or ad results?
4. Is a creator paid once we say yes, as built, or only once the ad runs?
5. Have creators agreed that their videos can be used as ads? If not, the send page should ask.
