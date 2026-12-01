<?php

/*
|--------------------------------------------------------------------------
| Sports section (live scores, standings, schedules, rosters)
|--------------------------------------------------------------------------
| Data comes from ESPN's public JSON endpoints (no API key). Every league
| below maps a URL slug on our site (/sports/{slug}) to ESPN's sport/league
| path. Add or remove leagues here, no code change needed.
|
| Cricket is discovered automatically (see EspnClient::cricketSeries), nothing to configure.
*/

return [
    'cache_prefix' => 'sports:v2:',

    // Set SPORTS_VERIFY_SSL=false in a LOCAL .env only if Windows/XAMPP has no CA bundle (cURL error 60). Keep true on the live server.
    'verify_ssl' => env('SPORTS_VERIFY_SSL', true),
    'timezone' => 'America/New_York', // US audience: all match times are shown in Eastern Time
    'timezone_label' => 'ET',

    // Window used by league pages: days back / days ahead.
    'days_back' => 3,
    'days_ahead' => 7,

    'sports' => [
        'football' => ['name' => 'Football', 'long' => 'American Football', 'terms' => ['scorecard' => 'Box Score', 'commentary' => 'Play-by-Play', 'squad' => 'Roster']],
        'basketball' => ['name' => 'Basketball', 'long' => 'Basketball', 'terms' => ['scorecard' => 'Box Score', 'commentary' => 'Play-by-Play', 'squad' => 'Roster']],
        'baseball' => ['name' => 'Baseball', 'long' => 'Baseball', 'terms' => ['scorecard' => 'Box Score', 'commentary' => 'Play-by-Play', 'squad' => 'Roster']],
        'hockey' => ['name' => 'Hockey', 'long' => 'Ice Hockey', 'terms' => ['scorecard' => 'Box Score', 'commentary' => 'Play-by-Play', 'squad' => 'Roster']],
        'soccer' => ['name' => 'Soccer', 'long' => 'Soccer', 'terms' => ['scorecard' => 'Match Stats', 'commentary' => 'Commentary', 'squad' => 'Lineups']],
        'cricket' => ['name' => 'Cricket', 'long' => 'Cricket', 'terms' => ['scorecard' => 'Scorecard', 'commentary' => 'Commentary', 'squad' => 'Squads']],
    ],

    'leagues' => [
        'nfl' => ['sport' => 'football', 'espn_sport' => 'football', 'espn_league' => 'nfl', 'about' => "The NFL is the top professional American football league in the United States, with 32 teams split between the AFC and NFC. The regular season runs from September to early January, followed by the playoffs and the Super Bowl in February.", 'name' => 'NFL', 'full' => 'National Football League', 'standings' => true],
        'college-football' => ['sport' => 'football', 'espn_sport' => 'football', 'espn_league' => 'college-football', 'about' => "NCAA Division I FBS college football is played from late August through early January, with conference play, rivalry weekends, the College Football Playoff and bowl games. Rankings and records are shown beside each team where available.", 'name' => 'College Football', 'full' => 'NCAA Division I FBS College Football', 'standings' => true],
        'nba' => ['sport' => 'basketball', 'espn_sport' => 'basketball', 'espn_league' => 'nba', 'about' => "The NBA is the premier professional basketball league in North America with 30 teams in the Eastern and Western Conferences. The regular season runs from October to April, followed by the Play-In Tournament, the playoffs and the NBA Finals in June.", 'name' => 'NBA', 'full' => 'National Basketball Association', 'standings' => true],
        'mlb' => ['sport' => 'baseball', 'espn_sport' => 'baseball', 'espn_league' => 'mlb', 'about' => "Major League Baseball has 30 teams in the American and National Leagues. The regular season runs from late March to September, followed by the postseason and the World Series in October.", 'name' => 'MLB', 'full' => 'Major League Baseball', 'standings' => true],
        'nhl' => ['sport' => 'hockey', 'espn_sport' => 'hockey', 'espn_league' => 'nhl', 'about' => "The NHL is the top professional ice hockey league in North America with 32 teams in the Eastern and Western Conferences. The regular season runs from October to April, and the Stanley Cup Playoffs follow in spring.", 'name' => 'NHL', 'full' => 'National Hockey League', 'standings' => true],
        'mls' => ['sport' => 'soccer', 'espn_sport' => 'soccer', 'espn_league' => 'usa.1', 'about' => "Major League Soccer is the top professional soccer league in the United States and Canada. Teams play in the Eastern and Western Conferences, and the season ends with the MLS Cup Playoffs and the MLS Cup final.", 'name' => 'MLS', 'full' => 'Major League Soccer', 'standings' => true],
        'premier-league' => ['sport' => 'soccer', 'espn_sport' => 'soccer', 'espn_league' => 'eng.1', 'about' => "The English Premier League is the top division of English soccer with 20 clubs. Matches are played from August to May, and many kick off in the morning in US Eastern Time.", 'name' => 'Premier League', 'full' => 'English Premier League', 'standings' => true],
        'champions-league' => ['sport' => 'soccer', 'espn_sport' => 'soccer', 'espn_league' => 'uefa.champions', 'about' => "The UEFA Champions League is Europe's elite club soccer competition, with a league phase followed by knockout rounds and a final in late May or early June. Most matches kick off in the afternoon in US Eastern Time.", 'name' => 'Champions League', 'full' => 'UEFA Champions League', 'standings' => true],
        // Cricket is dynamic: every series ESPN lists (internationals, tours, IPL, BBL, ...) is discovered automatically.
        // Each one lives at /sports/cricket-{espn series id}, e.g. /sports/cricket-8048 is the IPL.
    ],
];
