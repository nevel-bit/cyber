<?php
function displaySingleEliminationBracket($bracket, $existing_matches, $team_strength, $teams_by_id, $is_admin) {
    if (!isset($bracket['rounds']) || empty($bracket['rounds'])) {
        echo '<div class="no-tournaments-msg"><p>Сетка еще не сформирована.</p></div>';
        return;
    }
    ?>
    <div class="bracket-scroll-wrapper">
        <div class="tournament-bracket">
            <?php for ($round = 1; $round <= $bracket['total_rounds']; $round++): ?>
                <div class="bracket-round <?= $round == $bracket['total_rounds'] ? 'final-round' : '' ?>">
                    <div class="round-header">
                        <?= getRoundName($round, $bracket['total_rounds'], $bracket['total_teams']) ?>
                    </div>
                    
                    <?php 
                    if (isset($bracket['rounds'][$round])) {
                        foreach($bracket['rounds'][$round] as $match) {
                            displayMatch($match, $existing_matches, $team_strength, $is_admin);
                        }
                    }
                    ?>
                </div>
            <?php endfor; ?>
        </div>
    </div>
    <?php
}

function displayDoubleEliminationBracket($bracket, $existing_matches, $team_strength, $teams_by_id, $is_admin) {
    if (!isset($bracket['winners_bracket']) && !isset($bracket['losers_bracket'])) {
        echo '<div class="no-tournaments-msg"><p>Сетка еще не сформирована.</p></div>';
        return;
    }
    ?>
    <div class="bracket-scroll-wrapper">
        <div class="double-elimination-container">
            <div class="winners-section">
                <h3 class="bracket-section-title winners-title">
                    Верхняя сетка
                </h3>
                <div class="tournament-bracket">
                    <?php 
                    if (isset($bracket['winners_bracket']['rounds'])) {
                        $winners_rounds = count($bracket['winners_bracket']['rounds']);
                        for ($round = 1; $round <= $winners_rounds; $round++): 
                    ?>
                        <div class="bracket-round">
                            <div class="round-header winners-header">
                                Раунд <?= $round ?>
                            </div>
                            
                            <?php 
                            if (isset($bracket['winners_bracket']['rounds'][$round])) {
                                foreach($bracket['winners_bracket']['rounds'][$round] as $match) {
                                    displayMatch($match, $existing_matches, $team_strength, $is_admin, 'winners');
                                }
                            }
                            ?>
                        </div>
                    <?php 
                        endfor;
                    }
                    ?>
                    
                    <?php if (isset($bracket['grand_final'])): ?>
                    <div class="bracket-round grand-final-round">
                        <div class="round-header grand-final-header">
                            ФИНАЛ
                        </div>
                        <?php displayMatch($bracket['grand_final'], $existing_matches, $team_strength, $is_admin, 'grand_final'); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="losers-section">
                <h3 class="bracket-section-title losers-title">
                    Нижняя сетка
                </h3>
                <div class="tournament-bracket">
                    <?php 
                    if (isset($bracket['losers_bracket']['rounds']) && !empty($bracket['losers_bracket']['rounds'])) {
                        $losers_rounds = count($bracket['losers_bracket']['rounds']);
                        for ($round = 1; $round <= $losers_rounds; $round++): 
                    ?>
                        <div class="bracket-round">
                            <div class="round-header losers-header">
                                Раунд <?= $round ?>
                            </div>
                            
                            <?php 
                            if (isset($bracket['losers_bracket']['rounds'][$round])) {
                                foreach($bracket['losers_bracket']['rounds'][$round] as $match) {
                                    displayMatch($match, $existing_matches, $team_strength, $is_admin, 'losers');
                                }
                            }
                            ?>
                        </div>
                    <?php 
                        endfor;
                    } else {
                        echo '<div class="no-tournaments-msg"><p>Нижняя сетка будет заполнена после первых матчей.</p></div>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
    <?php
}

function displaySwissSystemBracket($bracket, $existing_matches, $team_strength, $teams_by_id, $is_admin) {
    echo "<!-- DEBUG: existing_matches count = " . count($existing_matches) . " -->";
    
    if (!isset($bracket['rounds']) || empty($bracket['rounds'])) {
        echo '<div class="no-tournaments-msg"><p>Сетка еще не сформирована.</p></div>';
        return;
    }
    
    $teamPoints = isset($bracket['team_points']) ? $bracket['team_points'] : [];
    ?>
    <div class="bracket-scroll-wrapper">
        
        <div class="tournament-bracket">
            <?php for ($round = 1; $round <= $bracket['total_rounds']; $round++): ?>
                <div class="bracket-round">
                    <div class="round-header">
                        Раунд <?= $round ?>
                    </div>
                    
                    <?php 
                    if (isset($bracket['rounds'][$round])) {
                        foreach($bracket['rounds'][$round] as $match) {
                            displaySwissMatch($match, $existing_matches, $team_strength, $is_admin, $teamPoints);
                        }
                    }
                    ?>
                </div>
            <?php endfor; ?>
            
            <?php if (isset($bracket['top3']) && $bracket['top3']['first']): ?>
            <div class="bracket-round podium-round">
                <div class="round-header podium-header">
                    Призовые места
                </div>
                
                <?php if ($bracket['top3']['first']): ?>
                <div class="swiss-podium-card first-place">
                    <div class="podium-rank">1 место</div>
                    <div class="podium-team-name"><?= htmlspecialchars($bracket['top3']['first']['team']['team_name']) ?></div>
                    <div class="podium-stats">
                        <span>Очки: <?= $bracket['top3']['first']['points'] ?></span>
                        <span>Бухгольц: <?= $bracket['top3']['first']['buchholz'] ?></span>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($bracket['top3']['second']): ?>
                <div class="swiss-podium-card second-place">
                    <div class="podium-rank">2 место</div>
                    <div class="podium-team-name"><?= htmlspecialchars($bracket['top3']['second']['team']['team_name']) ?></div>
                    <div class="podium-stats">
                        <span>Очки: <?= $bracket['top3']['second']['points'] ?></span>
                        <span>Бухгольц: <?= $bracket['top3']['second']['buchholz'] ?></span>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($bracket['top3']['third']): ?>
                <div class="swiss-podium-card third-place">
                    <div class="podium-rank">3 место</div>
                    <div class="podium-team-name"><?= htmlspecialchars($bracket['top3']['third']['team']['team_name']) ?></div>
                    <div class="podium-stats">
                        <span>Очки: <?= $bracket['top3']['third']['points'] ?></span>
                        <span>Бухгольц: <?= $bracket['top3']['third']['buchholz'] ?></span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

function displaySwissMatch($match, $existing_matches, $team_strength, $is_admin, $teamPoints) {
    $match_result = null;
    $team1_id = isset($match['team1']['team_id']) ? $match['team1']['team_id'] : null;
    $team2_id = isset($match['team2']['team_id']) ? $match['team2']['team_id'] : null;
    
    echo "<!-- DEBUG: team1_id=$team1_id, team2_id=$team2_id -->";
    
    foreach($existing_matches as $existing_match) {
        echo "<!-- DEBUG: Checking match - win_team_id={$existing_match['win_team_id']}, lose_team_id={$existing_match['lose_team_id']} -->";
        
        if(($existing_match['win_team_id'] == $team1_id && 
            $existing_match['lose_team_id'] == $team2_id) ||
           ($existing_match['win_team_id'] == $team2_id && 
            $existing_match['lose_team_id'] == $team1_id)) {
            $match_result = [
                'winner' => $existing_match['win_team_id'],
                'loser' => $existing_match['lose_team_id']
            ];
            echo "<!-- DEBUG: MATCH FOUND! -->";
            break;
        }
    }
    
    $is_bye_match = isset($match['is_bye']) && $match['is_bye'];
    
    $team1_points = isset($match['team1_points']) ? $match['team1_points'] : (isset($teamPoints[$team1_id]) ? $teamPoints[$team1_id] : 0);
    $team2_points = isset($match['team2_points']) ? $match['team2_points'] : (isset($teamPoints[$team2_id]) ? $teamPoints[$team2_id] : 0);
    ?>
    
    <div class="bracket-match" style="width: fit-content; max-width: 100%;">
        <?php if ($is_admin && !$match_result && !$is_bye_match && isset($match['team1']) && isset($match['team2'])): ?>
            <div class="admin-match-controls">
                <button class="admin-btn" onclick="showResultModal(<?= $match['match_number'] ?? 0 ?>, <?= $match['team1']['team_id'] ?>, '<?= htmlspecialchars($match['team1']['team_name']) ?>', <?= $match['team2']['team_id'] ?>, '<?= htmlspecialchars($match['team2']['team_name']) ?>')">
                    Ввести результат
                </button>
            </div>
        <?php endif; ?>
        
        <div class="match-container <?= ($match_result || $is_bye_match) ? 'winner' : '' ?>">
            <?php if ($is_bye_match && isset($match['team1'])): ?>
                <div class="bracket-team winner">
                    <div class="team-info">
                        <div class="team-name"><?= htmlspecialchars($match['team1']['team_name']) ?></div>
                        <div class="team-score">✓</div>
                        <div class="team-strength-small">
                            Очки: <?= $team1_points ?>
                        </div>
                    </div>
                </div>
                <div class="bracket-team" style="opacity: 0.3;">
                    <div class="team-info">
                        <div class="team-name">—</div>
                        <div class="team-score"></div>
                        <div class="team-strength-small">Автопроход</div>
                    </div>
                </div>
                <div class="match-info">
                    Автопроход
                </div>
            <?php elseif (isset($match['team1']) || isset($match['team2'])): ?>
                <div class="bracket-team <?= ($match_result && $match_result['winner'] == $team1_id) ? 'winner' : '' ?>
                                         <?= ($match_result && $match_result['loser'] == $team1_id) ? 'loser' : '' ?>">
                    <?php if (isset($match['team1'])): ?>
                        <div class="team-info">
                            <div class="team-name"><?= htmlspecialchars($match['team1']['team_name']) ?></div>
                            <div class="team-score">
                                <?= ($match_result && $match_result['winner'] == $team1_id) ? '✓' : '' ?>
                            </div>
                            <div class="team-strength-small">
                                Очки: <?= $team1_points ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="team-info">
                            <div class="team-name">Ожидание</div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="bracket-team <?= ($match_result && $match_result['winner'] == $team2_id) ? 'winner' : '' ?>
                                         <?= ($match_result && $match_result['loser'] == $team2_id) ? 'loser' : '' ?>">
                    <?php if (isset($match['team2'])): ?>
                        <div class="team-info">
                            <div class="team-name"><?= htmlspecialchars($match['team2']['team_name']) ?></div>
                            <div class="team-score">
                                <?= ($match_result && $match_result['winner'] == $team2_id) ? '✓' : '' ?>
                            </div>
                            <div class="team-strength-small">
                                Очки: <?= $team2_points ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="team-info">
                            <div class="team-name">Ожидание</div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="empty-slot">Ожидание команд</div>
            <?php endif; ?>
            
            <?php if ($match_result): ?>
                <div class="match-info">
                    Матч завершен
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

function displayMatch($match, $existing_matches, $team_strength, $is_admin, $bracket_type = 'single') {
    $match_result = null;
    $team1_id = isset($match['team1']['team_id']) ? $match['team1']['team_id'] : null;
    $team2_id = isset($match['team2']['team_id']) ? $match['team2']['team_id'] : null;
    
    foreach($existing_matches as $existing_match) {
        if(($existing_match['win_team_id'] == $team1_id && 
            $existing_match['lose_team_id'] == $team2_id) ||
           ($existing_match['win_team_id'] == $team2_id && 
            $existing_match['lose_team_id'] == $team1_id)) {
            $match_result = [
                'winner' => $existing_match['win_team_id'],
                'loser' => $existing_match['lose_team_id']
            ];
        }
    }
    
    $is_bye_match = isset($match['is_bye']) && $match['is_bye'];
    
    $border_color = '';
    if ($bracket_type === 'losers') {
        $border_color = 'border-color: rgba(255, 107, 107, 0.5);';
    }
    ?>
    
    <div class="bracket-match" style="<?= $border_color ?>">
        <?php if ($is_admin && !$match_result && !$is_bye_match && isset($match['team1']) && isset($match['team2'])): ?>
            <div class="admin-match-controls">
                <button class="admin-btn" onclick="showResultModal(<?= $match['match_number'] ?? 0 ?>, <?= $match['team1']['team_id'] ?>, '<?= htmlspecialchars($match['team1']['team_name']) ?>', <?= $match['team2']['team_id'] ?>, '<?= htmlspecialchars($match['team2']['team_name']) ?>')">
                    Ввести результат
                </button>
            </div>
        <?php endif; ?>
        
        <div class="match-container <?= ($match_result || $is_bye_match) ? 'winner' : '' ?>">
            <?php if ($is_bye_match && isset($match['team1'])): ?>
                <div class="bracket-team winner">
                    <div class="team-info">
                        <div class="team-name"><?= htmlspecialchars($match['team1']['team_name']) ?></div>
                        <div class="team-score">✓</div>
                        <div class="team-strength-small">
                            Сила: <?= isset($team_strength[$match['team1']['team_id']]) ? $team_strength[$match['team1']['team_id']] : '0' ?>
                        </div>
                    </div>
                </div>
                <div class="bracket-team" style="opacity: 0.3;">
                    <div class="team-info">
                        <div class="team-name">Автопроход</div>
                        <div class="team-score"></div>
                        <div class="team-strength-small">—</div>
                    </div>
                </div>
                
                <div class="match-info">
                    Автопроход
                </div>
            <?php elseif (isset($match['team1']) || isset($match['team2'])): ?>
                <div class="bracket-team <?= ($match_result && $match_result['winner'] == $team1_id) ? 'winner' : '' ?>
                                         <?= ($match_result && $match_result['loser'] == $team1_id) ? 'loser' : '' ?>">
                    <?php if (isset($match['team1'])): ?>
                        <div class="team-info">
                            <div class="team-name"><?= htmlspecialchars($match['team1']['team_name']) ?></div>
                            <div class="team-score">
                                <?= ($match_result && $match_result['winner'] == $team1_id) ? '✓' : '' ?>
                            </div>
                            <div class="team-strength-small">
                                Сила: <?= isset($team_strength[$team1_id]) ? $team_strength[$team1_id] : '0' ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="team-info">
                            <div class="team-name">Ожидание</div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="bracket-team <?= ($match_result && $match_result['winner'] == $team2_id) ? 'winner' : '' ?>
                                         <?= ($match_result && $match_result['loser'] == $team2_id) ? 'loser' : '' ?>">
                    <?php if (isset($match['team2'])): ?>
                        <div class="team-info">
                            <div class="team-name"><?= htmlspecialchars($match['team2']['team_name']) ?></div>
                            <div class="team-score">
                                <?= ($match_result && $match_result['winner'] == $team2_id) ? '✓' : '' ?>
                            </div>
                            <div class="team-strength-small">
                                Сила: <?= isset($team_strength[$team2_id]) ? $team_strength[$team2_id] : '0' ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="team-info">
                            <div class="team-name">Ожидание</div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="empty-slot">Ожидание команд    </div>
            <?php endif; ?>
            
            <?php if ($match_result): ?>
                <div class="match-info">
                    Матч завершен
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

function getRoundName($round, $total_rounds, $total_teams) {
    if ($round == $total_rounds) {
        return 'ФИНАЛ';
    }
    elseif ($round == $total_rounds - 1) {
        return 'Полуфинал';
    }
    else {
        $rounds_from_end = $total_rounds - $round + 1;
        $fraction_denominator = pow(2, $rounds_from_end - 1);
        
        if ($fraction_denominator == 1) {
            return 'ФИНАЛ';
        } elseif ($fraction_denominator == 2) {
            return 'Полуфинал';
        } elseif ($fraction_denominator <= 256) {
            $names = [
                4 => '1/4 финала',
                8 => '1/8 финала',
                16 => '1/16 финала',
                32 => '1/32 финала',
                64 => '1/64 финала',
                128 => '1/128 финала',
                256 => '1/256 финала'
            ];
            
            if (isset($names[$fraction_denominator])) {
                return $names[$fraction_denominator];
            } else {
                return "1/{$fraction_denominator} финала";
            }
        } else {
            return "Раунд {$round}";
        }
    }
}
