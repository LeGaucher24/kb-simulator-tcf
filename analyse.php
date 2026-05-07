<?php
/**
 * Point d'entrée AJAX : reçoit les 3 réponses de l'étudiant,
 * les envoie à l'API Mistral et retourne le HTML de correction.
 */
define('AJAX_SCRIPT', true); // Empêche Moodle de rediriger vers la page de login
require_once('../../config.php');

header('Content-Type: application/json');

// --- Vérification session sans redirection ---
if (!isloggedin()) {
    http_response_code(401);
    echo json_encode(['erreur' => 'Session expirée. Veuillez vous reconnecter.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erreur' => 'Méthode non autorisée']);
    exit;
}

// --- Récupération des données ---
$raw      = file_get_contents('php://input');
$data     = json_decode($raw, true);
$reponses = $data['reponses'] ?? [];
$cmid     = (int)($data['cmid'] ?? 0);

// --- Chargement de la configuration du module (sans exception fatale) ---
$cm = get_coursemodule_from_id('kbsimulator', $cmid, 0, false, IGNORE_MISSING);
if (!$cm) {
    http_response_code(400);
    echo json_encode(['erreur' => "Module introuvable (cmid=$cmid). Rechargez la page."]);
    exit;
}

$instance = $DB->get_record('kbsimulator', ['id' => $cm->instance]);
if (!$instance) {
    http_response_code(400);
    echo json_encode(['erreur' => "Instance KB Simulator introuvable en base de données."]);
    exit;
}

// --- Clé API Mistral (modifiez cette valeur avec votre clé) ---
$api_key = trim($instance->mistral_api_key ?? '');
if (empty($api_key)) {
    // Clé de secours codée en dur si le formulaire ne sauvegarde pas
    $api_key = 'mHocTFTf5WT8pBwzBEXeDXLbkeHHd7IU';
}

// --- Vérification : copie blanche ---
if (empty($reponses) || count(array_filter($reponses, fn($t) => strlen(trim($t)) >= 5)) === 0) {
    echo json_encode([
        'reponse' => "
        <div style='color:#721c24;background:#f8d7da;border:1px solid #f5c6cb;padding:20px;border-radius:8px;'>
            <h3>⚠️ Examen non valide</h3>
            <p>Vous n'avez rédigé aucun contenu. L'examinateur KB Academy ne peut pas évaluer une copie vide.</p>
            <p>Veuillez recommencer et répondre aux sujets proposés.</p>
        </div>"
    ]);
    exit;
}

// --- Sujets des tâches ---
$taches = [
    ["sujet" => "Vous avez découvert un nouveau centre de sport 'EnerGym'. Écrivez un message à un ami pour l'inviter. Décrivez le centre et précisez ce qu'il doit apporter."],
    ["sujet" => "Le télétravail est-il l'avenir ? Écrivez un court article pour exprimer votre opinion en présentant des avantages et des inconvénients."],
    ["sujet" => "Lisez les documents. Présentez les opinions des documents (40-60 mots) puis donnez votre avis personnel (80-120 mots)."],
];

// --- Construction du prompt ---
$prompt  = "Tu es l'examinateur expert KB Academy. Analyse les 3 tâches suivantes.\n";
$prompt .= "N'affiche pas de message pour préciser qu'il s'agit de ma demande.\n";
$prompt .= "NE mets PAS de balises <html>, <style> ou <body> et n'affiche pas le mot \`\`\`html\`\`\`.\n";
$prompt .= "Réponds en REMPLISSANT DIRECTEMENT CE FORMAT HTML pour chaque tâche :\n\n";
$prompt .= '<div class="evaluation-summary">
   <h3>Évaluation Globale</h3>
   <p>Niveau NCLC : <span class="score">[NIVEAU]</span></p>
   <p>Note : <span class="note">[NOTE]/60</span></p>
</div>

<div class="correction-card">
    <h3>Tâche [N°] <span class="score-badge">[NIVEAU NCLC]</span></h3>
    <p><b>Note :</b> <span class="note-highlight">[NOTE]/20</span></p>
    <ul>
        <li><b>Points forts :</b> [Contenu]</li>
        <li><b>Erreurs :</b> [Contenu]</li>
    </ul>
    <div class="expert-advice">
        💡 <b>Conseil de l\'expert :</b> [Ton conseil précis ici]
    </div>
    <div class="modele-b2">
        ✨ <b>Proposition de correction (Niveau C2) :</b>
        <p>[Version modèle riche en connecteurs logiques]</p>
    </div>
</div>' . "\n\n";

foreach ($reponses as $i => $texte) {
    $status  = strlen(trim($texte)) < 5 ? "CONTENU VIDE" : "À ANALYSER";
    $sujet   = $taches[$i]['sujet'] ?? '';
    $contenu = strlen(trim($texte)) < 5 ? "AUCUNE RÉPONSE FOURNIE" : $texte;
    $prompt .= "--- TÂCHE " . ($i + 1) . " ($status) ---\n";
    $prompt .= "Sujet : $sujet\n";
    $prompt .= "Réponse de l'étudiant : $contenu\n\n";
}
$prompt .= "Pour chaque tâche : appréciation (Lexique, Syntaxe, Cohérence), note sur 20, conseil personnalisé.\n";

// --- Appel API Mistral via cURL ---
$payload = json_encode([
    'model'    => 'mistral-small-latest',
    'messages' => [['role' => 'user', 'content' => $prompt]]
]);

$ch = curl_init('https://api.mistral.ai/v1/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Authorization: Bearer ' . $api_key,
        'Content-Type: application/json',
    ],
    CURLOPT_TIMEOUT        => 90,
    CURLOPT_SSL_VERIFYPEER => true,
]);

$response  = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_err  = curl_error($ch);
curl_close($ch);

if ($curl_err) {
    http_response_code(500);
    echo json_encode(['erreur' => "Erreur réseau cURL : $curl_err"]);
    exit;
}

if ($http_code !== 200) {
    $detail = json_decode($response, true);
    $msg    = $detail['message'] ?? $detail['error']['message'] ?? "Code HTTP $http_code";
    http_response_code(500);
    echo json_encode(['erreur' => "Mistral API : $msg"]);
    exit;
}

$res_json   = json_decode($response, true);
$contenu_ia = $res_json['choices'][0]['message']['content'] ?? '';

// --- Sauvegarde de la soumission en base ---
try {
    $DB->insert_record('kbsimulator_submissions', [
        'kbsimulatorid' => $instance->id,
        'userid'        => $USER->id,
        'reponse_t1'    => $reponses[0] ?? '',
        'reponse_t2'    => $reponses[1] ?? '',
        'reponse_t3'    => $reponses[2] ?? '',
        'correction_ia' => $contenu_ia,
        'timecreated'   => time(),
    ]);
} catch (Exception $e) {
    error_log("kbsimulator: échec sauvegarde soumission - " . $e->getMessage());
}

echo json_encode(['reponse' => $contenu_ia]);
exit;
