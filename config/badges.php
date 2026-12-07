<?php

// Permanent achievement badges. They pay nothing: once earned, a badge stays even if the number drops later.
// key => icon, title, text (what to do), metric, target.
// Metrics: bet_wins (won bets), daily_streak (longest run of daily bonuses), games (games of the linked player),
// regions (regions owned right now), missions (claimed missions, chests excluded), predict_right (right weekly
// guesses), sent (coins sent in total), plays (finished Tebak and Kuis plays of the linked player).
return [
    'bet_wins' => ['icon' => '🎯', 'title' => 'Penaruh Jitu', 'text' => '10 taruhan menang', 'metric' => 'bet_wins', 'target' => 10],
    'streak' => ['icon' => '🔥', 'title' => 'Rajin Masuk', 'text' => 'Bonus harian 7 hari beruntun', 'metric' => 'daily_streak', 'target' => 7],
    'veteran' => ['icon' => '🎮', 'title' => 'Veteran', 'text' => '100 game dimainkan', 'metric' => 'games', 'target' => 100],
    'landlord' => ['icon' => '🗺️', 'title' => 'Tuan Tanah', 'text' => 'Punya 5 wilayah', 'metric' => 'regions', 'target' => 5],
    'missions' => ['icon' => '📋', 'title' => 'Rajin Misi', 'text' => 'Klaim 20 misi', 'metric' => 'missions', 'target' => 20],
    'oracle' => ['icon' => '🔮', 'title' => 'Peramal', 'text' => '3 prediksi benar', 'metric' => 'predict_right', 'target' => 3],
    'generous' => ['icon' => '💸', 'title' => 'Dermawan', 'text' => 'Kirim 1.000 koin total', 'metric' => 'sent', 'target' => 1000],
    'guesser' => ['icon' => '🧩', 'title' => 'Ahli Tebak', 'text' => '30 Tebak/Kuis selesai', 'metric' => 'plays', 'target' => 30],
];
