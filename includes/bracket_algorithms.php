<?php

class SeedingAlgorithms {
    
    public static function strongVsWeak($teams, $team_strength) {
        usort($teams, function($a, $b) use ($team_strength) {
            return $team_strength[$b['team_id']] <=> $team_strength[$a['team_id']];
        });
        
        $pairs = [];
        $totalTeams = count($teams);
        
        for ($i = 0; $i < floor($totalTeams / 2); $i++) {
            $pairs[] = [
                'team1' => $teams[$i],
                'team2' => $teams[$totalTeams - 1 - $i]
            ];
        }
        
        if ($totalTeams % 2 == 1) {
            $pairs[] = [
                'team1' => $teams[floor($totalTeams / 2)],
                'team2' => null,
                'is_bye' => true
            ];
        }
        
        return $pairs;
    }
    
    public static function balanced($teams, $team_strength) {
        usort($teams, function($a, $b) use ($team_strength) {
            return $team_strength[$b['team_id']] <=> $team_strength[$a['team_id']];
        });
        
        $pairs = [];
        $totalTeams = count($teams);
        
        for ($i = 0; $i < floor($totalTeams / 2); $i++) {
            $pairs[] = [
                'team1' => $teams[$i * 2],
                'team2' => $teams[$i * 2 + 1]
            ];
        }
        
        if ($totalTeams % 2 == 1) {
            $pairs[] = [
                'team1' => $teams[$totalTeams - 1],
                'team2' => null,
                'is_bye' => true
            ];
        }
        
        return $pairs;
    }
    
}

class BracketTypes {
    public static function singleElimination($teams, $team_strength, $seeding_algorithm, $teams_by_id, $existing_matches) {
        $firstRoundPairs = self::applySeedingAlgorithm($teams, $team_strength, $seeding_algorithm);
        
        $bracket = [];
        $totalTeams = count($teams);
        
        if ($totalTeams === 0) {
            return $bracket;
        }
        
        $totalRounds = ceil(log($totalTeams, 2));
        
        $firstRound = [];
        $matchNumber = 1;
        
        foreach ($firstRoundPairs as $pair) {
            $firstRound[] = [
                'team1' => $pair['team1'],
                'team2' => $pair['team2'],
                'round' => 1,
                'match_number' => $matchNumber++,
                'is_bye' => isset($pair['is_bye']) ? $pair['is_bye'] : false
            ];
        }
        
        $bracket['rounds'][1] = $firstRound;
        
        $currentRoundMatches = $firstRound;
        
        for ($round = 2; $round <= $totalRounds; $round++) {
            $nextRoundMatches = self::getNextRoundTeams($currentRoundMatches, $teams_by_id, $existing_matches, $round - 1);
            $bracket['rounds'][$round] = $nextRoundMatches;
            $currentRoundMatches = $nextRoundMatches;
        }
        
        $bracket['total_teams'] = $totalTeams;
        $bracket['total_rounds'] = $totalRounds;
        $bracket['bracket_type'] = 'single_elimination';
        
        return $bracket;
    }
    
    public static function doubleElimination($teams, $team_strength, $seeding_algorithm, $teams_by_id, $existing_matches) {
        $firstRoundPairs = self::applySeedingAlgorithm($teams, $team_strength, $seeding_algorithm);
        
        $bracket = [];
        $totalTeams = count($teams);
        
        if ($totalTeams === 0) {
            return $bracket;
        }
        
        $winnersRounds = ceil(log($totalTeams, 2));
        
        $winnersFirstRound = [];
        $matchNumber = 1;
        
        foreach ($firstRoundPairs as $pair) {
            $winnersFirstRound[] = [
                'team1' => $pair['team1'],
                'team2' => $pair['team2'],
                'round' => 1,
                'match_number' => $matchNumber++,
                'is_bye' => isset($pair['is_bye']) ? $pair['is_bye'] : false,
                'bracket' => 'winners'
            ];
        }
        
        $bracket['winners_bracket']['rounds'][1] = $winnersFirstRound;
        
        $currentRoundMatches = $winnersFirstRound;
        
        for ($round = 2; $round <= $winnersRounds; $round++) {
            $nextRoundMatches = self::getNextRoundTeams($currentRoundMatches, $teams_by_id, $existing_matches, $round - 1, 'winners');
            $bracket['winners_bracket']['rounds'][$round] = $nextRoundMatches;
            $currentRoundMatches = $nextRoundMatches;
        }
        
        $losersRounds = [];
        $loserRoundNumber = 1;
        
        $losersFromWBR1 = [];
        if (isset($bracket['winners_bracket']['rounds'][1])) {
            foreach ($bracket['winners_bracket']['rounds'][1] as $match) {
                if (!isset($match['team1']) || !isset($match['team2'])) continue;
                if (isset($match['is_bye']) && $match['is_bye']) continue;
                
                $loser_id = self::getMatchLoser($match['team1']['team_id'], $match['team2']['team_id'], $existing_matches);
                if ($loser_id && isset($teams_by_id[$loser_id])) {
                    $losersFromWBR1[] = $teams_by_id[$loser_id];
                }
            }
        }
        
        if (count($losersFromWBR1) >= 2) {
            $lbR1Matches = [];
            $lbMatchNum = 1;
            
            for ($i = 0; $i < floor(count($losersFromWBR1) / 2); $i++) {
                $lbR1Matches[] = [
                    'team1' => $losersFromWBR1[$i * 2],
                    'team2' => $losersFromWBR1[$i * 2 + 1],
                    'round' => $loserRoundNumber,
                    'match_number' => $lbMatchNum++,
                    'bracket' => 'losers'
                ];
            }
            
            if (count($losersFromWBR1) % 2 == 1) {
                $lbR1Matches[] = [
                    'team1' => $losersFromWBR1[count($losersFromWBR1) - 1],
                    'team2' => null,
                    'round' => $loserRoundNumber,
                    'match_number' => $lbMatchNum++,
                    'is_bye' => true,
                    'bracket' => 'losers'
                ];
            }
            
            $losersRounds[$loserRoundNumber] = $lbR1Matches;
            $loserRoundNumber++;
            
            $currentLBWinners = [];
            
            for ($wbRound = 2; $wbRound <= $winnersRounds; $wbRound++) {
                $prevLBRound = $loserRoundNumber - 1;
                if (isset($losersRounds[$prevLBRound])) {
                    foreach ($losersRounds[$prevLBRound] as $match) {
                        if (isset($match['is_bye']) && $match['is_bye'] && isset($match['team1'])) {
                            $currentLBWinners[] = $match['team1'];
                            continue;
                        }
                        
                        if (!isset($match['team1']) || !isset($match['team2'])) continue;
                        
                        $winner_id = self::getMatchWinner($match['team1']['team_id'], $match['team2']['team_id'], $existing_matches);
                        if ($winner_id && isset($teams_by_id[$winner_id])) {
                            $currentLBWinners[] = $teams_by_id[$winner_id];
                        }
                    }
                }
                
                $losersFromCurrentWB = [];
                if (isset($bracket['winners_bracket']['rounds'][$wbRound])) {
                    foreach ($bracket['winners_bracket']['rounds'][$wbRound] as $match) {
                        if (!isset($match['team1']) || !isset($match['team2'])) continue;
                        if (isset($match['is_bye']) && $match['is_bye']) continue;
                        
                        $loser_id = self::getMatchLoser($match['team1']['team_id'], $match['team2']['team_id'], $existing_matches);
                        if ($loser_id && isset($teams_by_id[$loser_id])) {
                            $losersFromCurrentWB[] = $teams_by_id[$loser_id];
                        }
                    }
                }
                
                if (count($currentLBWinners) > 0 && count($losersFromCurrentWB) > 0) {
                    $mixedMatches = [];
                    $lbMatchNum = 1;
                    
                    $maxPairs = min(count($currentLBWinners), count($losersFromCurrentWB));
                    for ($i = 0; $i < $maxPairs; $i++) {
                        $mixedMatches[] = [
                            'team1' => $currentLBWinners[$i],
                            'team2' => $losersFromCurrentWB[$i],
                            'round' => $loserRoundNumber,
                            'match_number' => $lbMatchNum++,
                            'bracket' => 'losers'
                        ];
                    }
                    
                    $remaining = array_merge(
                        array_slice($currentLBWinners, $maxPairs),
                        array_slice($losersFromCurrentWB, $maxPairs)
                    );
                    
                    for ($i = 0; $i < floor(count($remaining) / 2); $i++) {
                        $mixedMatches[] = [
                            'team1' => $remaining[$i * 2],
                            'team2' => $remaining[$i * 2 + 1],
                            'round' => $loserRoundNumber,
                            'match_number' => $lbMatchNum++,
                            'bracket' => 'losers'
                        ];
                    }
                    
                    if (count($remaining) % 2 == 1) {
                        $mixedMatches[] = [
                            'team1' => $remaining[count($remaining) - 1],
                            'team2' => null,
                            'round' => $loserRoundNumber,
                            'match_number' => $lbMatchNum++,
                            'is_bye' => true,
                            'bracket' => 'losers'
                        ];
                    }
                    
                    $losersRounds[$loserRoundNumber] = $mixedMatches;
                    $loserRoundNumber++;
                    $currentLBWinners = [];
                }
                
                if ($loserRoundNumber > 2) {
                    $prevLBRound = $loserRoundNumber - 1;
                    $winnersForNextRound = [];
                    
                    if (isset($losersRounds[$prevLBRound])) {
                        foreach ($losersRounds[$prevLBRound] as $match) {
                            if (isset($match['is_bye']) && $match['is_bye'] && isset($match['team1'])) {
                                $winnersForNextRound[] = $match['team1'];
                                continue;
                            }
                            
                            if (!isset($match['team1']) || !isset($match['team2'])) continue;
                            
                            $winner_id = self::getMatchWinner($match['team1']['team_id'], $match['team2']['team_id'], $existing_matches);
                            if ($winner_id && isset($teams_by_id[$winner_id])) {
                                $winnersForNextRound[] = $teams_by_id[$winner_id];
                            }
                        }
                    }
                    
                    if (count($winnersForNextRound) >= 2) {
                        $internalMatches = [];
                        $lbMatchNum = 1;
                        
                        for ($i = 0; $i < floor(count($winnersForNextRound) / 2); $i++) {
                            $internalMatches[] = [
                                'team1' => $winnersForNextRound[$i * 2],
                                'team2' => $winnersForNextRound[$i * 2 + 1],
                                'round' => $loserRoundNumber,
                                'match_number' => $lbMatchNum++,
                                'bracket' => 'losers'
                            ];
                        }
                        
                        if (count($winnersForNextRound) % 2 == 1) {
                            $internalMatches[] = [
                                'team1' => $winnersForNextRound[count($winnersForNextRound) - 1],
                                'team2' => null,
                                'round' => $loserRoundNumber,
                                'match_number' => $lbMatchNum++,
                                'is_bye' => true,
                                'bracket' => 'losers'
                            ];
                        }
                        
                        $losersRounds[$loserRoundNumber] = $internalMatches;
                        $loserRoundNumber++;
                    }
                }
            }
        }
        
        $bracket['losers_bracket']['rounds'] = $losersRounds;
        
        $winnersChampion = null;
        $losersChampion = null;
        
        if (isset($bracket['winners_bracket']['rounds'][$winnersRounds])) {
            $finalWBMatches = $bracket['winners_bracket']['rounds'][$winnersRounds];
            
            if (count($finalWBMatches) > 0) {
                $finalMatch = $finalWBMatches[0];
                
                if (isset($finalMatch['team1']) && isset($finalMatch['team2'])) {
                    $winner_id = self::getMatchWinner(
                        $finalMatch['team1']['team_id'], 
                        $finalMatch['team2']['team_id'], 
                        $existing_matches
                    );
                    
                    if ($winner_id && isset($teams_by_id[$winner_id])) {
                        $winnersChampion = $teams_by_id[$winner_id];
                    }
                } elseif (isset($finalMatch['team1']) && !isset($finalMatch['team2'])) {
                    $winnersChampion = $finalMatch['team1'];
                }
            }
        }
        
        if (!empty($losersRounds)) {
            $lastLBRound = max(array_keys($losersRounds));
            $finalLBMatches = $losersRounds[$lastLBRound];
            
            if (count($finalLBMatches) > 0) {
                $finalMatch = $finalLBMatches[0];
                
                if (isset($finalMatch['team1']) && isset($finalMatch['team2'])) {
                    $winner_id = self::getMatchWinner(
                        $finalMatch['team1']['team_id'], 
                        $finalMatch['team2']['team_id'], 
                        $existing_matches
                    );
                    
                    if ($winner_id && isset($teams_by_id[$winner_id])) {
                        $losersChampion = $teams_by_id[$winner_id];
                    }
                } elseif (isset($finalMatch['team1']) && !isset($finalMatch['team2'])) {
                    $losersChampion = $finalMatch['team1'];
                }
            }
        }
        
        if (!$winnersChampion || !$losersChampion) {
            $teamStats = [];
            foreach ($teams as $team) {
                $lossCount = 0;
                $winCount = 0;
                
                foreach ($existing_matches as $match) {
                    if ($match['lose_team_id'] > 0) {
                        if ($match['lose_team_id'] == $team['team_id']) $lossCount++;
                        if ($match['win_team_id'] == $team['team_id']) $winCount++;
                    }
                }
                
                $teamStats[$team['team_id']] = [
                    'team' => $team,
                    'wins' => $winCount,
                    'losses' => $lossCount
                ];
            }
            
            if (!$winnersChampion) {
                $maxWinsNoLoss = 0;
                foreach ($teamStats as $stat) {
                    if ($stat['losses'] == 0 && $stat['wins'] > $maxWinsNoLoss) {
                        $maxWinsNoLoss = $stat['wins'];
                        $winnersChampion = $stat['team'];
                    }
                }
            }
            
            if (!$losersChampion) {
                $maxWinsOneLoss = 0;
                foreach ($teamStats as $stat) {
                    if ($stat['losses'] == 1 && $stat['wins'] > $maxWinsOneLoss) {
                        if (!$winnersChampion || $stat['team']['team_id'] != $winnersChampion['team_id']) {
                            $maxWinsOneLoss = $stat['wins'];
                            $losersChampion = $stat['team'];
                        }
                    }
                }
            }
        }
        
        $bracket['grand_final'] = [
            'team1' => $winnersChampion,
            'team2' => $losersChampion,
            'round' => 'grand_final',
            'bracket' => 'grand_final'
        ];
        
        $losersRoundsCount = !empty($losersRounds) ? max(array_keys($losersRounds)) : 0;
        $totalRoundsDE = max($winnersRounds, $losersRoundsCount);
        
        $bracket['total_teams'] = $totalTeams;
        $bracket['total_rounds'] = $totalRoundsDE;
        $bracket['bracket_type'] = 'double_elimination';
        
        return $bracket;
    }
    
    public static function swissSystem($teams, $team_strength, $seeding_algorithm, $teams_by_id, $existing_matches) {
        $bracket = [];
        $totalTeams = count($teams);
        
        if ($totalTeams === 0) {
            return $bracket;
        }
        
        $totalRounds = ceil(log($totalTeams, 2));
        
        for ($round = 1; $round <= $totalRounds; $round++) {
            $roundMatches = [];
            
            $teamPoints = [];
            $teamOpponents = [];
            
            foreach ($teams as $team) {
                $teamPoints[$team['team_id']] = 0;
                $teamOpponents[$team['team_id']] = [];
            }
            
            $matchesPerRound = floor($totalTeams / 2);
            
            $matchesProcessed = 0;
            foreach ($existing_matches as $match) {
                if ($match['lose_team_id'] > 0) {
                    $matchRound = floor($matchesProcessed / $matchesPerRound) + 1;
                    
                    if ($matchRound < $round) {
                        if (isset($teamPoints[$match['win_team_id']])) {
                            $teamPoints[$match['win_team_id']]++;
                            $teamOpponents[$match['win_team_id']][] = $match['lose_team_id'];
                        }
                        
                        if (isset($teamOpponents[$match['lose_team_id']])) {
                            $teamOpponents[$match['lose_team_id']][] = $match['win_team_id'];
                        }
                    }
                    
                    $matchesProcessed++;
                }
            }
            
            if ($round > 1) {
                for ($prevRound = 1; $prevRound < $round; $prevRound++) {
                    if (isset($bracket['rounds'][$prevRound])) {
                        foreach ($bracket['rounds'][$prevRound] as $match) {
                            if (isset($match['is_bye']) && $match['is_bye'] && isset($match['team1'])) {
                                $teamPoints[$match['team1']['team_id']] += 0.5;
                            }
                        }
                    }
                }
            }
            
            if ($round > 1) {
                $playedMatches = 0;
                foreach ($existing_matches as $match) {
                    if ($match['lose_team_id'] > 0) {
                        $playedMatches++;
                    }
                }
                
                $requiredMatches = $matchesPerRound * ($round - 1);
                
                if ($playedMatches < $requiredMatches) {
                    break;
                }
            }
            
            if ($round == 1) {
                $pairs = self::applySeedingAlgorithm($teams, $team_strength, $seeding_algorithm);
                
                $matchNumber = 1;
                foreach ($pairs as $pair) {
                    $team1_points = isset($pair['team1']) ? $teamPoints[$pair['team1']['team_id']] : 0;
                    $team2_points = isset($pair['team2']) ? $teamPoints[$pair['team2']['team_id']] : 0;
                    
                    $roundMatches[] = [
                        'team1' => $pair['team1'],
                        'team2' => $pair['team2'],
                        'round' => $round,
                        'match_number' => $matchNumber++,
                        'is_bye' => isset($pair['is_bye']) ? $pair['is_bye'] : false,
                        'team1_points' => $team1_points,
                        'team2_points' => $team2_points
                    ];
                }
            } else {
                
                $pointGroups = [];
                foreach ($teams as $team) {
                    $points = $teamPoints[$team['team_id']];
                    if (!isset($pointGroups[$points])) {
                        $pointGroups[$points] = [];
                    }
                    $pointGroups[$points][] = $team;
                }
                
                krsort($pointGroups);
                
                $matchNumber = 1;
                
                foreach ($pointGroups as $points => $groupTeams) {
                    $groupStrength = [];
                    foreach ($groupTeams as $team) {
                        $groupStrength[$team['team_id']] = $team_strength[$team['team_id']];
                    }
                    
                    $pairs = self::applySeedingAlgorithm($groupTeams, $groupStrength, $seeding_algorithm);
                    
                    foreach ($pairs as $pair) {
                        $roundMatches[] = [
                            'team1' => $pair['team1'],
                            'team2' => $pair['team2'],
                            'round' => $round,
                            'match_number' => $matchNumber++,
                            'is_bye' => isset($pair['is_bye']) ? $pair['is_bye'] : false,
                            'team1_points' => isset($pair['team1']) ? $teamPoints[$pair['team1']['team_id']] : 0,
                            'team2_points' => isset($pair['team2']) ? $teamPoints[$pair['team2']['team_id']] : 0
                        ];
                    }
                }
            }
            
            $bracket['rounds'][$round] = $roundMatches;
        }
        
        $teamPoints = [];
        $teamOpponents = [];
        
        foreach ($teams as $team) {
            $teamPoints[$team['team_id']] = 0;
            $teamOpponents[$team['team_id']] = [];
        }
        
        foreach ($existing_matches as $match) {
            if ($match['lose_team_id'] > 0) {
                if (isset($teamPoints[$match['win_team_id']])) {
                    $teamPoints[$match['win_team_id']]++;
                    $teamOpponents[$match['win_team_id']][] = $match['lose_team_id'];
                }
                if (isset($teamOpponents[$match['lose_team_id']])) {
                    $teamOpponents[$match['lose_team_id']][] = $match['win_team_id'];
                }
            }
        }
        
        foreach ($bracket['rounds'] as $round_num => $round_matches) {
            foreach ($round_matches as $match) {
                if (isset($match['is_bye']) && $match['is_bye'] && isset($match['team1'])) {
                    $teamPoints[$match['team1']['team_id']] += 0.5;
                }
            }
        }
        
        $finalStandings = [];
        foreach ($teams as $team) {
            $points = $teamPoints[$team['team_id']];
            
            $buchholz = 0;
            foreach ($teamOpponents[$team['team_id']] as $opponentId) {
                if (isset($teamPoints[$opponentId])) {
                    $buchholz += $teamPoints[$opponentId];
                }
            }
            
            $finalStandings[] = [
                'team' => $team,
                'points' => $points,
                'buchholz' => $buchholz
            ];
        }
        
        usort($finalStandings, function($a, $b) {
            if ($a['points'] != $b['points']) {
                return $b['points'] <=> $a['points'];
            }
            return $b['buchholz'] <=> $a['buchholz'];
        });
        
        $bracket['top3'] = [
            'first' => isset($finalStandings[0]) ? $finalStandings[0] : null,
            'second' => isset($finalStandings[1]) ? $finalStandings[1] : null,
            'third' => isset($finalStandings[2]) ? $finalStandings[2] : null
        ];
        
        $bracket['total_teams'] = $totalTeams;
        $bracket['total_rounds'] = $totalRounds;
        $bracket['bracket_type'] = 'swiss_system';
        $bracket['team_points'] = $teamPoints;
        
        return $bracket;
    }
    
    
    private static function applySeedingAlgorithm($teams, $team_strength, $algorithm) {
        switch ($algorithm) {
            case 'balanced':
                return SeedingAlgorithms::balanced($teams, $team_strength);
            case 'strong_vs_weak':
            default:
                return SeedingAlgorithms::strongVsWeak($teams, $team_strength);
        }
    }
    
    private static function getMatchWinner($team1_id, $team2_id, $existing_matches) {
        foreach ($existing_matches as $match) {
            if (($match['win_team_id'] == $team1_id && $match['lose_team_id'] == $team2_id) ||
                ($match['win_team_id'] == $team2_id && $match['lose_team_id'] == $team1_id)) {
                return $match['win_team_id'];
            }
        }
        return null;
    }
    
    private static function getMatchLoser($team1_id, $team2_id, $existing_matches) {
        foreach ($existing_matches as $match) {
            if (($match['win_team_id'] == $team1_id && $match['lose_team_id'] == $team2_id) ||
                ($match['win_team_id'] == $team2_id && $match['lose_team_id'] == $team1_id)) {
                return $match['lose_team_id'];
            }
        }
        return null;
    }
    
    private static function getNextRoundTeams($currentRoundMatches, $teams_by_id, $existing_matches, $round, $bracket_type = 'winners') {
        $nextRoundTeams = [];
        
        $pairs = array_chunk($currentRoundMatches, 2);
        
        foreach ($pairs as $index => $pair) {
            $team1 = null;
            $team2 = null;
            
            if (isset($pair[0])) {
                $match1 = $pair[0];
                if (isset($match1['team1']) && isset($match1['team2'])) {
                    $winner1 = self::getMatchWinner($match1['team1']['team_id'], $match1['team2']['team_id'], $existing_matches);
                    if ($winner1 && isset($teams_by_id[$winner1])) {
                        $team1 = $teams_by_id[$winner1];
                    }
                } elseif (isset($match1['team1']) && !isset($match1['team2']) && isset($match1['is_bye']) && $match1['is_bye']) {
                    $team1 = $match1['team1'];
                }
            }
            
            if (isset($pair[1])) {
                $match2 = $pair[1];
                if (isset($match2['team1']) && isset($match2['team2'])) {
                    $winner2 = self::getMatchWinner($match2['team1']['team_id'], $match2['team2']['team_id'], $existing_matches);
                    if ($winner2 && isset($teams_by_id[$winner2])) {
                        $team2 = $teams_by_id[$winner2];
                    }
                } elseif (isset($match2['team1']) && !isset($match2['team2']) && isset($match2['is_bye']) && $match2['is_bye']) {
                    $team2 = $match2['team1'];
                }
            }
            
            $nextRoundTeams[] = [
                'team1' => $team1,
                'team2' => $team2,
                'round' => $round + 1,
                'match_number' => $index + 1,
                'bracket' => $bracket_type
            ];
        }
        
        return $nextRoundTeams;
    }
}
