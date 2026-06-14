const fs = require('fs');
const demofile = require('demofile');

const demoFilePath = process.argv[2];

if (!demoFilePath) {
    console.log(JSON.stringify({ error: 'Не указан путь к демо-файлу' }));
    process.exit(1);
}

if (!fs.existsSync(demoFilePath)) {
    console.log(JSON.stringify({ error: 'Файл не найден' }));
    process.exit(1);
}

const buffer = fs.readFileSync(demoFilePath);
const demo = new demofile.DemoFile();

const matchData = {
    teams: {
        CT: {
            name: 'Counter-Terrorists',
            score: 0,
            players: []
        },
        T: {
            name: 'Terrorists',
            score: 0,
            players: []
        }
    }
};

const playerStats = {};

demo.on('player_death', e => {
    const attacker = e.attacker;
    const victim = e.player;
    
    if (attacker && attacker.userId !== victim.userId) {
        const attackerId = attacker.userId;
        
        if (!playerStats[attackerId]) {
            playerStats[attackerId] = {
                name: attacker.name,
                team: attacker.teamNumber,
                kills: 0,
                deaths: 0,
                headshots: 0,
                grenade_damage: 0,
                enemies_flashed: 0
            };
        }
        
        playerStats[attackerId].kills++;
        
        if (e.headshot) {
            playerStats[attackerId].headshots++;
        }
    }
    
    if (victim) {
        const victimId = victim.userId;
        
        if (!playerStats[victimId]) {
            playerStats[victimId] = {
                name: victim.name,
                team: victim.teamNumber,
                kills: 0,
                deaths: 0,
                headshots: 0,
                grenade_damage: 0,
                enemies_flashed: 0
            };
        }
        
        playerStats[victimId].deaths++;
    }
});

demo.on('player_hurt', e => {
    const attacker = e.attacker;
    const victim = e.player;
    
    if (attacker && victim && attacker.userId !== victim.userId) {
        const attackerId = attacker.userId;
        const weapon = e.weapon;
        
        if (weapon && (weapon.includes('grenade') || weapon.includes('molotov') || weapon.includes('incendiary'))) {
            if (!playerStats[attackerId]) {
                playerStats[attackerId] = {
                    name: attacker.name,
                    team: attacker.teamNumber,
                    kills: 0,
                    deaths: 0,
                    headshots: 0,
                    grenade_damage: 0,
                    enemies_flashed: 0
                };
            }
            
            playerStats[attackerId].grenade_damage += e.dmgHealth;
        }
    }
});

demo.on('player_blind', e => {
    const attacker = e.attacker;
    const victim = e.player;
    
    if (attacker && victim && attacker.userId !== victim.userId && attacker.teamNumber !== victim.teamNumber) {
        const attackerId = attacker.userId;
        
        if (!playerStats[attackerId]) {
            playerStats[attackerId] = {
                name: attacker.name,
                team: attacker.teamNumber,
                kills: 0,
                deaths: 0,
                headshots: 0,
                grenade_damage: 0,
                enemies_flashed: 0
            };
        }
        
        playerStats[attackerId].enemies_flashed++;
    }
});

demo.on('round_end', e => {
    const teams = demo.teams;
    
    if (teams[2]) { // CT
        matchData.teams.CT.score = teams[2].score;
    }
    
    if (teams[3]) { // T
        matchData.teams.T.score = teams[3].score;
    }
});

demo.on('end', () => {
    for (const playerId in playerStats) {
        const player = playerStats[playerId];
        const hs_percent = player.kills > 0 ? Math.round((player.headshots / player.kills) * 100) : 0;
        
        const playerData = {
            name: player.name,
            kills: player.kills,
            deaths: player.deaths,
            hs_percent: hs_percent,
            grenade_damage: Math.round(player.grenade_damage),
            enemies_flashed: player.enemies_flashed
        };
        
        if (player.team === 2) {
            matchData.teams.CT.players.push(playerData);
        } else if (player.team === 3) {
            matchData.teams.T.players.push(playerData);
        }
    }
    
    matchData.teams.CT.players.sort((a, b) => b.kills - a.kills);
    matchData.teams.T.players.sort((a, b) => b.kills - a.kills);
    
    console.log(JSON.stringify(matchData, null, 2));
});

demo.on('error', err => {
    console.log(JSON.stringify({ error: err.message }));
    process.exit(1);
});

try {
    demo.parse(buffer);
} catch (err) {
    console.log(JSON.stringify({ error: err.message }));
    process.exit(1);
}
