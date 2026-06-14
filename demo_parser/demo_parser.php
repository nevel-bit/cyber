<?php
include "includes/header.php";
require_once "includes/auth.php";

require_admin();

$message = "";
$msg_type = "";
$parsed_data = null;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["demo_file"])) {
    $file = $_FILES["demo_file"];
    
    if ($file["error"] !== UPLOAD_ERR_OK) {
        $message = "Ошибка при загрузке файла";
        $msg_type = "error";
    } else {
        $file_ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        if ($file_ext !== "dem") {
            $message = "Неверный формат файла. Требуется .dem файл";
            $msg_type = "error";
        } else {
            $upload_dir = "uploads/demos/";
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $temp_filename = uniqid("demo_") . ".dem";
            $temp_filepath = $upload_dir . $temp_filename;
            
            if (move_uploaded_file($file["tmp_name"], $temp_filepath)) {
                $python_script = __DIR__ . "/parse_demo.py";
                
                $python_commands = ["python", "python3", "py"];
                $output = null;
                
                foreach ($python_commands as $py_cmd) {
                    $command = $py_cmd . " " . escapeshellarg($python_script) . " " . escapeshellarg($temp_filepath);
                    $output = shell_exec($command . " 2>&1");
                    
                    $test_decode = json_decode($output, true);
                    if ($test_decode !== null) {
                        break;
                    }
                }
                
                unlink($temp_filepath);
                
                $parsed_data = json_decode($output, true);
                
                if ($parsed_data && !isset($parsed_data['error'])) {
                    $message = "Демо-файл успешно обработан!";
                    $msg_type = "success";
                } else {
                    $error_msg = $parsed_data['error'] ?? $output;
                    $message = "Ошибка при парсинге демо-файла: " . $error_msg;
                    $msg_type = "error";
                }
            } else {
                $message = "Ошибка при сохранении файла";
                $msg_type = "error";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Парсинг демо-файлов CS</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .demo-parser-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 30px;
            background: linear-gradient(145deg, #1a1d24, #12141a);
            border: 2px solid #2d2f36;
            border-radius: 12px;
        }
        
        .upload-form {
            margin-bottom: 30px;
            padding: 20px;
            background: rgba(18, 20, 26, 0.8);
            border-radius: 8px;
            border: 1px solid #2d2f36;
        }
        
        .file-input-wrapper {
            position: relative;
            display: inline-block;
            margin-bottom: 15px;
        }
        
        .file-input-wrapper input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-input-label {
            display: inline-block;
            padding: 10px 20px;
            background: rgba(0, 255, 195, 0.1);
            border: 1px solid rgba(0, 255, 195, 0.3);
            border-radius: 6px;
            color: #00ffc3;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .file-input-label:hover {
            background: rgba(0, 255, 195, 0.2);
            border-color: #00ffc3;
        }
        
        .upload-btn {
            padding: 10px 30px;
            background: linear-gradient(90deg, #00ffc3, #0078ff);
            border: none;
            border-radius: 6px;
            color: #000;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-left: 15px;
        }
        
        .upload-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 255, 195, 0.4);
        }
        
        .parsed-data {
            margin-top: 30px;
        }
        
        .team-block {
            margin-bottom: 30px;
            padding: 20px;
            background: rgba(18, 20, 26, 0.8);
            border-radius: 8px;
            border: 2px solid #2d2f36;
        }
        
        .team-block.team-ct {
            border-color: rgba(0, 120, 255, 0.5);
        }
        
        .team-block.team-t {
            border-color: rgba(255, 193, 7, 0.5);
        }
        
        .team-header {
            font-size: 1.5em;
            font-weight: bold;
            margin-bottom: 15px;
            color: #00ffc3;
        }
        
        .team-score {
            font-size: 2em;
            font-weight: bold;
            margin-bottom: 20px;
        }
        
        .players-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .players-table th,
        .players-table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #2d2f36;
        }
        
        .players-table th {
            color: #00ffc3;
            font-weight: bold;
        }
        
        .players-table td {
            color: #f0f0f0;
        }
        
        .json-output {
            margin-top: 20px;
            padding: 15px;
            background: #12141a;
            border: 1px solid #2d2f36;
            border-radius: 6px;
            max-height: 400px;
            overflow-y: auto;
        }
        
        .json-output pre {
            color: #00ffc3;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            margin: 0;
        }
    </style>
</head>
<body>
<div class="demo-parser-container">
    <h2>Парсинг демо-файлов CS:GO/CS2</h2>
    
    <?php if ($message): ?>
        <div class="<?= $msg_type ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    
    <div class="upload-form">
        <form method="post" enctype="multipart/form-data">
            <div class="file-input-wrapper">
                <label class="file-input-label">
                    📁 Выбрать .dem файл
                    <input type="file" name="demo_file" accept=".dem" required>
                </label>
            </div>
            <button type="submit" class="upload-btn">🔍 Парсить демо</button>
        </form>
    </div>
    
    <?php if ($parsed_data): ?>
    <div class="parsed-data">
        <h3>Результаты матча</h3>
        
        <?php if (isset($parsed_data['rounds_data']) && count($parsed_data['rounds_data']) > 0): ?>
        <div style="margin-bottom: 20px; padding: 15px; background: rgba(18, 20, 26, 0.8); border-radius: 8px; border: 1px solid #2d2f36;">
            <h4 style="color: #00ffc3; margin-bottom: 10px;">📊 Анализ раундов</h4>
            <p style="color: #f0f0f0;">
                Всего раундов: <strong><?= count($parsed_data['rounds_data']) ?></strong><br>
                Важных раундов (match point, overtime): <strong><?= count(array_filter($parsed_data['rounds_data'], function($r) { return $r['importance'] > 1.3; })) ?></strong>
            </p>
        </div>
        <?php endif; ?>
        
        <div style="margin-bottom: 20px; padding: 15px; background: rgba(0, 255, 195, 0.05); border-radius: 8px; border: 1px solid rgba(0, 255, 195, 0.2);">
            <h4 style="color: #00ffc3; margin-bottom: 10px;">💡 Impact Rating - Алгоритм полезности игрока</h4>
            <p style="color: #f0f0f0; font-size: 0.9em; line-height: 1.6;">
                <strong>Impact Rating</strong> учитывает не только количество убийств, но и их качество:<br>
                • <strong>Opening kills</strong> - первые убийства в раунде (важнее обычных)<br>
                • <strong>Clutch kills</strong> - убийства при численном меньшинстве<br>
                • <strong>Multi kills</strong> - 3+ убийства в одном раунде<br>
                • <strong>Важность раунда</strong> - убийства на match point и в overtime весят больше<br>
                • <strong>Utility impact</strong> - урон гранатами и эффективные ослепления<br>
                • <strong>Survival</strong> - выживаемость и K/D ratio<br>
                <br>
                <em>Шкала: 0.0 - 2.0 (чем выше, тем полезнее игрок для команды)</em>
            </p>
        </div>
        
        <!-- Команда CT -->
        <?php if (isset($parsed_data['teams']['CT'])): ?>
        <div class="team-block team-ct">
            <div class="team-header">
                <?= htmlspecialchars($parsed_data['teams']['CT']['name']) ?>
            </div>
            <div class="team-score">
                Счет: <?= $parsed_data['teams']['CT']['score'] ?>
            </div>
            
            <table class="players-table">
                <thead>
                    <tr>
                        <th>Игрок</th>
                        <th>K</th>
                        <th>D</th>
                        <th>K/D</th>
                        <th>HS%</th>
                        <th>Урон гранатами</th>
                        <th>Ослеплено</th>
                        <th>Opening</th>
                        <th>Clutch</th>
                        <th>Multi</th>
                        <th style="color: #00ffc3; font-weight: bold;">Impact</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($parsed_data['teams']['CT']['players'] as $player): ?>
                    <tr>
                        <td><?= htmlspecialchars($player['name']) ?></td>
                        <td><?= $player['kills'] ?></td>
                        <td><?= $player['deaths'] ?></td>
                        <td><?= $player['kd_ratio'] ?? 0 ?></td>
                        <td><?= $player['hs_percent'] ?>%</td>
                        <td><?= $player['grenade_damage'] ?></td>
                        <td><?= $player['enemies_flashed'] ?></td>
                        <td><?= $player['opening_kills'] ?? 0 ?></td>
                        <td><?= $player['clutch_kills'] ?? 0 ?></td>
                        <td><?= $player['multikills'] ?? 0 ?></td>
                        <td style="color: #00ffc3; font-weight: bold; font-size: 1.1em;">
                            <?= $player['impact_rating'] ?? 0 ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <!-- Команда T -->
        <?php if (isset($parsed_data['teams']['T'])): ?>
        <div class="team-block team-t">
            <div class="team-header">
                <?= htmlspecialchars($parsed_data['teams']['T']['name']) ?>
            </div>
            <div class="team-score">
                Счет: <?= $parsed_data['teams']['T']['score'] ?>
            </div>
            
            <table class="players-table">
                <thead>
                    <tr>
                        <th>Игрок</th>
                        <th>K</th>
                        <th>D</th>
                        <th>K/D</th>
                        <th>HS%</th>
                        <th>Урон гранатами</th>
                        <th>Ослеплено</th>
                        <th>Opening</th>
                        <th>Clutch</th>
                        <th>Multi</th>
                        <th style="color: #00ffc3; font-weight: bold;">Impact</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($parsed_data['teams']['T']['players'] as $player): ?>
                    <tr>
                        <td><?= htmlspecialchars($player['name']) ?></td>
                        <td><?= $player['kills'] ?></td>
                        <td><?= $player['deaths'] ?></td>
                        <td><?= $player['kd_ratio'] ?? 0 ?></td>
                        <td><?= $player['hs_percent'] ?>%</td>
                        <td><?= $player['grenade_damage'] ?></td>
                        <td><?= $player['enemies_flashed'] ?></td>
                        <td><?= $player['opening_kills'] ?? 0 ?></td>
                        <td><?= $player['clutch_kills'] ?? 0 ?></td>
                        <td><?= $player['multikills'] ?? 0 ?></td>
                        <td style="color: #00ffc3; font-weight: bold; font-size: 1.1em;">
                            <?= $player['impact_rating'] ?? 0 ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <h3>JSON данные</h3>
        <div class="json-output">
            <pre><?= json_encode($parsed_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?></pre>
        </div>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
