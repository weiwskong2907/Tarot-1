<?php

$majors = [
    0 => ['name_en' => 'The Fool', 'name_cn' => '愚者', 'keywords_en' => 'New beginnings, innocence', 'keywords_cn' => '新的开始，天真'],
    1 => ['name_en' => 'The Magician', 'name_cn' => '魔术师', 'keywords_en' => 'Manifestation, resourcefulness', 'keywords_cn' => '显化，足智多谋'],
    2 => ['name_en' => 'The High Priestess', 'name_cn' => '女祭司', 'keywords_en' => 'Intuition, unconscious', 'keywords_cn' => '直觉，潜意识'],
    3 => ['name_en' => 'The Empress', 'name_cn' => '皇后', 'keywords_en' => 'Femininity, nature', 'keywords_cn' => '女性特质，自然'],
    4 => ['name_en' => 'The Emperor', 'name_cn' => '皇帝', 'keywords_en' => 'Authority, structure', 'keywords_cn' => '权威，结构'],
    5 => ['name_en' => 'The Hierophant', 'name_cn' => '教皇', 'keywords_en' => 'Tradition, conformity', 'keywords_cn' => '传统，从众'],
    6 => ['name_en' => 'The Lovers', 'name_cn' => '恋人', 'keywords_en' => 'Love, harmony', 'keywords_cn' => '爱，和谐'],
    7 => ['name_en' => 'The Chariot', 'name_cn' => '战车', 'keywords_en' => 'Control, willpower', 'keywords_cn' => '控制，意志力'],
    8 => ['name_en' => 'Strength', 'name_cn' => '力量', 'keywords_en' => 'Courage, persuasion', 'keywords_cn' => '勇气，说服'],
    9 => ['name_en' => 'The Hermit', 'name_cn' => '隐士', 'keywords_en' => 'Introspection, guidance', 'keywords_cn' => '内省，指引'],
    10 => ['name_en' => 'Wheel of Fortune', 'name_cn' => '命运之轮', 'keywords_en' => 'Good luck, karma', 'keywords_cn' => '好运，业力'],
    11 => ['name_en' => 'Justice', 'name_cn' => '正义', 'keywords_en' => 'Justice, fairness', 'keywords_cn' => '正义，公平'],
    12 => ['name_en' => 'The Hanged Man', 'name_cn' => '倒吊人', 'keywords_en' => 'Pause, surrender', 'keywords_cn' => '暂停，臣服'],
    13 => ['name_en' => 'Death', 'name_cn' => '死神', 'keywords_en' => 'Endings, change', 'keywords_cn' => '结束，改变'],
    14 => ['name_en' => 'Temperance', 'name_cn' => '节制', 'keywords_en' => 'Balance, moderation', 'keywords_cn' => '平衡，节制'],
    15 => ['name_en' => 'The Devil', 'name_cn' => '恶魔', 'keywords_en' => 'Addiction, materialism', 'keywords_cn' => '成瘾，唯物主义'],
    16 => ['name_en' => 'The Tower', 'name_cn' => '高塔', 'keywords_en' => 'Disaster, upheaval', 'keywords_cn' => '灾难，剧变'],
    17 => ['name_en' => 'The Star', 'name_cn' => '星星', 'keywords_en' => 'Hope, faith', 'keywords_cn' => '希望，信仰'],
    18 => ['name_en' => 'The Moon', 'name_cn' => '月亮', 'keywords_en' => 'Illusion, fear', 'keywords_cn' => '幻觉，恐惧'],
    19 => ['name_en' => 'The Sun', 'name_cn' => '太阳', 'keywords_en' => 'Positivity, fun', 'keywords_cn' => '积极，乐趣'],
    20 => ['name_en' => 'Judgement', 'name_cn' => '审判', 'keywords_en' => 'Judgement, rebirth', 'keywords_cn' => '审判，重生'],
    21 => ['name_en' => 'The World', 'name_cn' => '世界', 'keywords_en' => 'Completion, accomplishment', 'keywords_cn' => '完成，成就']
];

$suits = [
    'Wands' => ['cn' => '权杖', 'element' => 'Fire/火'],
    'Cups' => ['cn' => '圣杯', 'element' => 'Water/水'],
    'Swords' => ['cn' => '宝剑', 'element' => 'Air/风'],
    'Pentacles' => ['cn' => '星币', 'element' => 'Earth/土']
];

$ranks = [
    1 => ['en' => 'Ace', 'cn' => '王牌'],
    2 => ['en' => 'Two', 'cn' => '二'],
    3 => ['en' => 'Three', 'cn' => '三'],
    4 => ['en' => 'Four', 'cn' => '四'],
    5 => ['en' => 'Five', 'cn' => '五'],
    6 => ['en' => 'Six', 'cn' => '六'],
    7 => ['en' => 'Seven', 'cn' => '七'],
    8 => ['en' => 'Eight', 'cn' => '八'],
    9 => ['en' => 'Nine', 'cn' => '九'],
    10 => ['en' => 'Ten', 'cn' => '十'],
    11 => ['en' => 'Page', 'cn' => '侍从'],
    12 => ['en' => 'Knight', 'cn' => '骑士'],
    13 => ['en' => 'Queen', 'cn' => '王后'],
    14 => ['en' => 'King', 'cn' => '国王']
];

$cards = [];

// Generate Majors
foreach ($majors as $num => $data) {
    $cards[] = [
        'id' => $num, // Use 0-21 for ID temporarily, or just sequential
        'number' => $num,
        'name_en' => $data['name_en'],
        'name_cn' => $data['name_cn'],
        'suit' => 'Major',
        'keywords_en' => $data['keywords_en'],
        'keywords_cn' => $data['keywords_cn'],
        'meaning_upright_en' => "Upright meaning of {$data['name_en']}",
        'meaning_upright_cn' => "{$data['name_cn']}的正位含义",
        'meaning_reversed_en' => "Reversed meaning of {$data['name_en']}",
        'meaning_reversed_cn' => "{$data['name_cn']}的逆位含义",
        'description_en' => "Description of {$data['name_en']}",
        'description_cn' => "{$data['name_cn']}的描述"
    ];
}

// Generate Minors
$id = 22;
foreach ($suits as $suitEn => $suitData) {
    foreach ($ranks as $rankNum => $rankData) {
        $nameEn = "{$rankData['en']} of {$suitEn}";
        $nameCn = "{$suitData['cn']}{$rankData['cn']}";
        
        $cards[] = [
            'id' => $id++,
            'number' => $rankNum,
            'name_en' => $nameEn,
            'name_cn' => $nameCn,
            'suit' => $suitEn,
            'keywords_en' => "Keywords for $nameEn",
            'keywords_cn' => "$nameCn 的关键词",
            'meaning_upright_en' => "Upright meaning of $nameEn",
            'meaning_upright_cn' => "$nameCn 的正位含义",
            'meaning_reversed_en' => "Reversed meaning of $nameEn",
            'meaning_reversed_cn' => "$nameCn 的逆位含义",
            'description_en' => "Description of $nameEn",
            'description_cn' => "$nameCn 的描述"
        ];
    }
}

file_put_contents(__DIR__ . '/data/tarot_cards.json', json_encode($cards, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "Generated " . count($cards) . " cards.\n";
