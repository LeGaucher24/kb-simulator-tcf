<?php
require_once('../../config.php');
require_once($CFG->dirroot . '/mod/kbsimulator/lib.php');

$id = required_param('id', PARAM_INT); // Course Module ID
$cm = get_coursemodule_from_id('kbsimulator', $id, 0, false, MUST_EXIST);
$course   = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$instance = $DB->get_record('kbsimulator', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$PAGE->set_url('/mod/kbsimulator/view.php', ['id' => $id]);
$PAGE->set_title(format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));

$duration_seconds = ($instance->duration_minutes ?? 60) * 60;

echo $OUTPUT->header();
?>

<style>
/* --- BASE & LAYOUT --- */
#kb-simulator-wrapper {
    font-family: 'Segoe UI', Arial, sans-serif;
    background-color: #f0f2f5;
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 100%;
}
.kb-overlay {
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background-color: rgba(0, 86, 179, 0.95);
    display: flex; justify-content: center; align-items: center;
    z-index: 1000;
}
.kb-welcome-card {
    background: white; padding: 40px; border-radius: 15px;
    text-align: center; max-width: 550px;
    box-shadow: 0 15px 35px rgba(0,0,0,0.2);
}
.kb-prep-list { text-align: left; margin: 25px 0; background: #f8f9fa; padding: 15px; border-radius: 8px; }
.kb-timer-header {
    width: 100%; background-color: #343a40; color: #ffc107;
    padding: 12px 25px; font-weight: bold;
    position: sticky; top: 0; z-index: 100;
    display: flex; justify-content: center; align-items: center; gap: 30px;
}
.kb-main-card {
    background-color: white; width: 95%; max-width: 700px;
    margin: 30px 0; padding: 30px; border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    animation: kb-slideIn 0.5s ease-out;
}
.kb-logo-title { color: #007bff; margin-bottom: 20px; text-align: center; }
.kb-instruction-box {
    background-color: #fff9db; border: 1px solid #ffe066;
    padding: 20px; border-radius: 8px; margin-bottom: 15px;
}
.kb-objective { font-size: 0.85em; font-weight: bold; color: #856404; margin-top: 10px; display: block; }
.kb-docs-section h4 { text-decoration: underline; margin: 15px 0 5px; }
.kb-docs-section p { font-size: 0.95em; background: #fff; padding: 10px; border-radius: 4px; border: 1px solid #eee; }
#kb-simulator-wrapper textarea {
    width: 100%; height: 180px; padding: 15px; font-size: 16px;
    border: 1px solid #ced4da; border-radius: 6px; box-sizing: border-box;
    transition: all 0.3s; resize: vertical;
}
#kb-simulator-wrapper textarea:focus { border-color: #007bff; outline: none; box-shadow: 0 0 5px rgba(0,123,255,0.2); }
#kb-simulator-wrapper textarea:disabled { background-color: #e9ecef; cursor: not-allowed; }
.kb-word-counter-container { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; font-size: 0.9em; }
.kb-word-counter { color: #666; }
.kb-error { color: #dc3545; font-weight: bold; }
.kb-success { color: #28a745; font-weight: bold; }
.kb-warning-text { color: #dc3545; font-weight: bold; }
.kb-action-row { margin-top: 20px; text-align: center; }
.kb-btn-next, .kb-btn-validate, #kb-start-btn {
    color: white; border: none; padding: 12px 30px;
    border-radius: 6px; cursor: pointer; font-weight: bold;
    font-size: 1em; transition: opacity 0.2s;
}
.kb-btn-next { background-color: #007bff; }
#kb-btn-stop {
    background-color: #dc3545;
    color: white;
    border: none;
    padding: 6px 16px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: bold;
    font-size: 0.85em;
    transition: opacity 0.2s;
}
#kb-btn-stop:hover { opacity: 0.85; }
.kb-btn-validate, #kb-start-btn { background-color: #28a745; }
.kb-btn-next:hover, .kb-btn-validate:hover, #kb-start-btn:hover { opacity: 0.9; }
.kb-hidden { display: none !important; }
.kb-task-container { animation: kb-fadeIn 0.5s ease-in; }
.kb-loader-spinner {
    border: 6px solid #f3f3f3; border-top: 6px solid #007bff;
    border-radius: 50%; width: 50px; height: 50px;
    animation: kb-spin 1s linear infinite; margin: 30px auto;
}
.correction-card {
    background: #fff; border-radius: 12px; padding: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    border-left: 8px solid #007bff; margin-bottom: 25px;
    transition: transform 0.2s;
}
.correction-card:hover { transform: scale(1.01); }
.correction-card h3 { color: #1a2a6c; margin-top: 0; border-bottom: 2px solid #f0f2f5; padding-bottom: 10px; display: flex; justify-content: space-between; }
.correction-card ul { list-style: none; padding: 0; }
.correction-card li { padding: 8px 0; border-bottom: 1px solid #f8f9fa; color: #444; }
.correction-card li:before { content: "•"; color: #007bff; font-weight: bold; display: inline-block; width: 1em; }
.score-badge { background: #28a745; color: white; padding: 4px 12px; border-radius: 20px; font-size: 0.8em; font-weight: bold; }
.note-highlight { color: #007bff; font-weight: bold; font-size: 1.1em; }
.expert-advice { background: #e7f3ff; padding: 15px; border-radius: 8px; margin-top: 15px; border: 1px dashed #007bff; color: #0056b3; }
.expert-advice strong { color: #004085; }
.evaluation-summary { background: #fff; border-radius: 12px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border: 8px solid #ff5100; margin-bottom: 25px; }
.evaluation-summary h3 { text-align: center; text-decoration: underline; color: rgb(16,16,75); }
.modele-b2 { background-color: #f9f9f9; border-top: 1px solid #ddd; padding: 15px; margin-top: 15px; border-radius: 4px; font-size: 0.95em; line-height: 1.5; }
.modele-b2 b { color: #2c3e50; }
#kb-correction-display { display: flex; flex-direction: column; gap: 25px; margin-top: 20px; }
@keyframes kb-spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
@keyframes kb-fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
@keyframes kb-slideIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
</style>

<div id="kb-simulator-wrapper">

    <!-- ÉCRAN D'ACCUEIL -->
    <div id="kb-welcome-screen" class="kb-overlay">
        <div class="kb-welcome-card">
            <h1 class="kb-logo-title">KB Academy</h1>
            <h2>Prêt pour l'examen ?</h2>
            <p>Cet entraînement à l'expression écrite du TCF Canada dure <strong><?php echo ($instance->duration_minutes ?? 60); ?> minutes</strong>.</p>
            <div class="kb-prep-list">
                <p>📌 <strong>Tâche 1 :</strong> Rédiger un message amical (60 à 120 mots).</p>
                <p>📌 <strong>Tâche 2 :</strong> Rédiger un article de blog (120 à 150 mots).</p>
                <p>📌 <strong>Tâche 3 :</strong> Analyser deux documents et donner son avis (150 à 200 mots).</p>
                <p style="color:#dc3545;font-size:0.85em;margin-top:10px;">⚠️ À la fin du chrono, la saisie sera bloquée.</p>
            </div>
            <button id="kb-start-btn" onclick="kbLancerExamen()">Je suis prêt, on commence !</button>
            <button onclick="kbQuitterSimulateur()" style="width:100%;margin-top:12px;padding:12px;background:none;color:#dc3545;border:2px solid #dc3545;border-radius:6px;cursor:pointer;font-weight:bold;font-size:1em;transition:all 0.2s;" onmouseover="this.style.background='#dc3545';this.style.color='white'" onmouseout="this.style.background='none';this.style.color='#dc3545'">
                Quitter le simulateur
            </button>
        </div>
    </div>

    <!-- TIMER -->
    <div id="kb-header-timer" class="kb-timer-header kb-hidden">
        <span>Temps restant : <span id="kb-timer">--:--</span></span>
        <button id="kb-btn-stop" onclick="kbArreterExamen()" title="Terminer l'examen maintenant">
            ⏹ Terminer l'examen
        </button>
    </div>

    <!-- CONTENEUR PRINCIPAL -->
    <div id="kb-main-container" class="kb-main-card kb-hidden">

        <!-- TÂCHE 1 -->
        <div id="kb-section-t1" class="kb-task-container">
            <div class="kb-instruction-box">
                <h3 id="kb-t1-title"></h3>
                <p id="kb-t1-text"></p>
                <div class="kb-objective">(60 - 120 mots)</div>
            </div>
            <textarea id="kb-input-t1" oninput="kbUpdateCount(1, 60, 120)" placeholder="Rédigez votre message ici..."></textarea>
            <div class="kb-word-counter-container">
                <div class="kb-word-counter">Mots : <span id="kb-count-1" class="kb-error">0</span> / 120</div>
                <div id="kb-warn-1" class="kb-warning-text"></div>
            </div>
            <div class="kb-action-row">
                <button class="kb-btn-next" id="kb-btn-next-1" onclick="kbValiderEtape(1, 60, 120)">Valider la Tâche 1</button>
            </div>
        </div>

        <!-- TÂCHE 2 -->
        <div id="kb-section-t2" class="kb-task-container kb-hidden">
            <div class="kb-instruction-box">
                <h3 id="kb-t2-title"></h3>
                <p id="kb-t2-text"></p>
                <div class="kb-objective">(120 - 150 mots)</div>
            </div>
            <textarea id="kb-input-t2" oninput="kbUpdateCount(2, 120, 150)" placeholder="Rédigez votre article ici..."></textarea>
            <div class="kb-word-counter-container">
                <div class="kb-word-counter">Mots : <span id="kb-count-2" class="kb-error">0</span> / 150</div>
                <div id="kb-warn-2" class="kb-warning-text"></div>
            </div>
            <div class="kb-action-row">
                <button class="kb-btn-next" id="kb-btn-next-2" onclick="kbValiderEtape(2, 120, 150)">Valider la Tâche 2</button>
            </div>
        </div>

        <!-- TÂCHE 3 -->
        <div id="kb-section-t3" class="kb-task-container kb-hidden">
            <div class="kb-instruction-box">
                <h3 id="kb-t3-title"></h3>
                <p id="kb-t3-text"></p>
                <div class="kb-docs-section">
                    <h4 id="kb-t3-doc1-title"></h4>
                    <p id="kb-t3-doc1-content"></p>
                    <h4 id="kb-t3-doc2-title"></h4>
                    <p id="kb-t3-doc2-content"></p>
                </div>
                <div class="kb-objective">(150 - 200 mots)</div>
            </div>
            <textarea id="kb-input-t3" oninput="kbUpdateCount(3, 150, 200)" placeholder="Rédigez votre analyse ici..."></textarea>
            <div class="kb-word-counter-container">
                <div class="kb-word-counter">Mots : <span id="kb-count-3" class="kb-error">0</span> / 200</div>
                <div id="kb-warn-3" class="kb-warning-text"></div>
            </div>
            <div class="kb-action-row">
                <button class="kb-btn-validate" onclick="kbValiderExamen()">Terminer l'examen complet ➡️</button>
            </div>
        </div>
    </div>

    <!-- SECTION CORRECTION -->
    <div id="kb-correction-section" class="kb-main-card kb-hidden">
        <h2 style="text-align:center;color:#28a745;">Résultats de l'Examen</h2>
        <div id="kb-results-loader" class="kb-hidden">
            <div class="kb-loader-spinner"></div>
            <p style="text-align:center;">Analyse détaillée par l'IA de KB Academy en cours...</p>
        </div>
        <div id="kb-correction-display"></div>
        <div style="display:flex;gap:15px;margin-top:30px;">
            <button onclick="kbRefaire()" style="flex:1;padding:15px;background:#6c757d;color:white;border:none;border-radius:5px;cursor:pointer;font-weight:bold;">
                Refaire un test
            </button>
            <button onclick="kbQuitterSimulateur()" style="flex:1;padding:15px;background:#dc3545;color:white;border:none;border-radius:5px;cursor:pointer;font-weight:bold;">
                Quitter le simulateur
            </button>
        </div>
    </div>

</div>

<script>
const KB_CMID = <?php echo (int)$id; ?>;
const KB_ANALYSE_URL = '<?php echo $CFG->wwwroot; ?>/mod/kbsimulator/analyse.php';
const KB_DURATION = <?php echo (int)$duration_seconds; ?>;
const KB_COURSE_URL = '<?php echo $CFG->wwwroot; ?>/course/view.php?id=<?php echo (int)$course->id; ?>';

const kbContent = {
    t1: {
        title: "Tâche 1 : Message amical",
        text: "Vous avez découvert un nouveau centre de sport 'EnerGym'. Écrivez un message à un ami pour l'inviter. Décrivez le centre et précisez ce qu'il doit apporter."
    },
    t2: {
        title: "Tâche 2 : Article de blog",
        text: "Le télétravail est-il l'avenir ? Écrivez un court article pour exprimer votre opinion en présentant des avantages et des inconvénients."
    },
    t3: {
        title: "Tâche 3 : Rôle De La Télévision",
        text: "Lisez les documents. Présentez les opinions des documents (40-60 mots) puis donnez votre avis personnel (80-120 mots).",
        d1Title: "Document 1",
        d1Text: "La télévision est un puissant vecteur de culture permettant l'accès à la connaissance pour tous.",
        d2Title: "Document 2",
        d2Text: "Elle peut cependant limiter les interactions sociales et exposer les plus jeunes à des contenus inadaptés."
    }
};

// ============================================================
// GESTION DE L'ÉTAT (persistance après actualisation)
// ============================================================
const KB_STATE_KEY = 'kb_exam_state_' + KB_CMID;

function kbSauvegarderEtat() {
    const state = {
        phase:        kbGetPhase(),
        tempsRestant: kbTempsRestant,
        t1:           document.getElementById('kb-input-t1')?.value || '',
        t2:           document.getElementById('kb-input-t2')?.value || '',
        t3:           document.getElementById('kb-input-t3')?.value || '',
        tacheVisible: kbGetTacheVisible(),
        correctionHtml: document.getElementById('kb-correction-display')?.innerHTML || '',
        timestamp:    Date.now(),
    };
    sessionStorage.setItem(KB_STATE_KEY, JSON.stringify(state));
}

function kbGetPhase() {
    if (!document.getElementById('kb-correction-section').classList.contains('kb-hidden')) return 'correction';
    if (!document.getElementById('kb-main-container').classList.contains('kb-hidden')) return 'examen';
    return 'accueil';
}

function kbGetTacheVisible() {
    if (!document.getElementById('kb-section-t3').classList.contains('kb-hidden')) return 3;
    if (!document.getElementById('kb-section-t2').classList.contains('kb-hidden')) return 2;
    return 1;
}

function kbAfficherBandeauReprise(message, onContinuer) {
    // Affiche un bandeau sur l'écran d'accueil proposant de reprendre ou recommencer
    const card = document.querySelector('.kb-welcome-card');
    if (!card) { onContinuer(); return; }

    const bandeau = document.createElement('div');
    bandeau.style.cssText = 'background:#fff3cd;border:1px solid #ffc107;border-radius:8px;padding:15px;margin-top:20px;text-align:center;';
    bandeau.innerHTML = `
        <p style="margin:0 0 12px;font-weight:bold;color:#856404;">🔔 ${message}</p>
        <button onclick="kbQuitterSimulateur()" style="background:#dc3545;color:white;border:none;padding:10px 20px;border-radius:6px;cursor:pointer;font-weight:bold;margin-right:10px;">
            Quitter le simulateur
        </button>
        <button onclick="kbNouvelleSession()" style="background:#6c757d;color:white;border:none;padding:10px 20px;border-radius:6px;cursor:pointer;font-weight:bold;">
            Recommencer
        </button>`;
    card.appendChild(bandeau);

    // Masquer le bouton "Je suis prêt" et le bouton "Quitter" du haut
    const btnStart = document.getElementById('kb-start-btn');
    if (btnStart) btnStart.style.display = 'none';

    // Masquer le bouton quitter du haut (inutile quand le bandeau est affiché)
    const btnsCard = card.querySelectorAll('button');
    btnsCard.forEach(btn => {
        if (btn.textContent.trim() === 'Quitter le simulateur' && btn !== bandeau.querySelector('button')) {
            btn.style.display = 'none';
        }
    });

    window._kbOnContinuer = onContinuer;
}

function kbContinuerSession() {
    if (window._kbOnContinuer) window._kbOnContinuer();
}

function kbQuitterSimulateur() {
    sessionStorage.removeItem(KB_STATE_KEY);
    window.location.href = KB_COURSE_URL;
}

function kbNouvelleSession() {
    sessionStorage.removeItem(KB_STATE_KEY);
    window.location.reload();
}

function kbRestaurerEtat() {
    const raw = sessionStorage.getItem(KB_STATE_KEY);
    if (!raw) return false;

    let state;
    try { state = JSON.parse(raw); } catch(e) {
        sessionStorage.removeItem(KB_STATE_KEY);
        return false;
    }

    // Ne jamais restaurer un état trop vieux (> 3h)
    if (state.timestamp && (Date.now() - state.timestamp) > 3 * 60 * 60 * 1000) {
        sessionStorage.removeItem(KB_STATE_KEY);
        return false;
    }

    if (state.phase === 'accueil') return false;

    // Phase correction : afficher un bandeau de reprise sur l'accueil
    if (state.phase === 'correction') {
        kbAfficherBandeauReprise('Vous avez déjà terminé cet examen.', () => {
            document.getElementById('kb-welcome-screen').style.display = 'none';
            document.getElementById('kb-correction-section').classList.remove('kb-hidden');
            document.getElementById('kb-results-loader').classList.add('kb-hidden');
            document.getElementById('kb-correction-display').innerHTML = state.correctionHtml;
        });
        return true;
    }

    if (state.phase === 'examen') {
        // Afficher l'interface examen
        document.getElementById('kb-welcome-screen').style.display = 'none';
        document.getElementById('kb-header-timer').classList.remove('kb-hidden');
        document.getElementById('kb-main-container').classList.remove('kb-hidden');

        // Restaurer les textes
        if (state.t1) document.getElementById('kb-input-t1').value = state.t1;
        if (state.t2) document.getElementById('kb-input-t2').value = state.t2;
        if (state.t3) document.getElementById('kb-input-t3').value = state.t3;

        // Afficher les tâches déjà validées
        if (state.tacheVisible >= 2) {
            document.getElementById('kb-section-t2').classList.remove('kb-hidden');
            document.getElementById('kb-btn-next-1').style.display = 'none';
            document.getElementById('kb-t2-title').innerHTML = kbContent.t2.title;
            document.getElementById('kb-t2-text').innerHTML  = kbContent.t2.text;
        }
        if (state.tacheVisible >= 3) {
            document.getElementById('kb-section-t3').classList.remove('kb-hidden');
            document.getElementById('kb-btn-next-2').style.display = 'none';
            document.getElementById('kb-t3-title').innerHTML       = kbContent.t3.title;
            document.getElementById('kb-t3-text').innerHTML        = kbContent.t3.text;
            document.getElementById('kb-t3-doc1-title').innerHTML  = kbContent.t3.d1Title;
            document.getElementById('kb-t3-doc1-content').innerHTML= kbContent.t3.d1Text;
            document.getElementById('kb-t3-doc2-title').innerHTML  = kbContent.t3.d2Title;
            document.getElementById('kb-t3-doc2-content').innerHTML= kbContent.t3.d2Text;
        }

        // Afficher la tâche 1 sans animation
        document.getElementById('kb-t1-title').innerHTML = kbContent.t1.title;
        document.getElementById('kb-t1-text').innerHTML  = kbContent.t1.text;

        // Relancer le timer avec le temps restant
        kbActiverSecurite();
        kbStartTimer(state.tempsRestant || KB_DURATION);

        // Mettre à jour les compteurs
        kbUpdateCount(1, 60, 120);
        kbUpdateCount(2, 120, 150);
        kbUpdateCount(3, 150, 200);

        return true;
    }
    return false;
}

// ============================================================

let kbTempsRestant = KB_DURATION;

function kbTypeWriter(id, text, speed, callback) {
    let i = 0;
    const el = document.getElementById(id);
    if (!el) return;
    el.innerHTML = "";
    function type() {
        if (i < text.length) { el.innerHTML += text.charAt(i); i++; setTimeout(type, speed); }
        else if (callback) callback();
    }
    type();
}

function kbActiverSecurite() {
    document.addEventListener('contextmenu', e => e.preventDefault());
    document.querySelectorAll('#kb-simulator-wrapper textarea').forEach(zone => {
        zone.onpaste = (e) => {
            e.preventDefault();
            alert("⚠️ Le copier-coller est interdit pour garantir l'authenticité de l'examen !");
        };
        zone.oncopy = (e) => e.preventDefault();
    });
}

function kbLancerExamen() {
    document.getElementById('kb-welcome-screen').style.display = 'none';
    document.getElementById('kb-header-timer').classList.remove('kb-hidden');
    document.getElementById('kb-main-container').classList.remove('kb-hidden');
    kbActiverSecurite();
    kbStartTimer(KB_DURATION);
    kbTypeWriter("kb-t1-title", kbContent.t1.title, 20, () => {
        kbTypeWriter("kb-t1-text", kbContent.t1.text, 10);
    });
}

function kbStartTimer(duration) {
    kbTempsRestant = duration;
    const display = document.getElementById('kb-timer');
    const header  = document.getElementById('kb-header-timer');
    const countdown = setInterval(() => {
        let m = parseInt(kbTempsRestant / 60), s = parseInt(kbTempsRestant % 60);
        display.textContent = `${m}:${s < 10 ? '0' + s : s}`;
        kbSauvegarderEtat(); // sauvegarde à chaque seconde
        if (--kbTempsRestant < 0) {
            clearInterval(countdown);
            display.textContent = "0:00";
            header.style.backgroundColor = "#dc3545";
            kbBloquerTout();
            sessionStorage.removeItem(KB_STATE_KEY); // nettoyer après expiration
            alert("Temps écoulé ! Votre saisie a été verrouillée.");
        }
    }, 1000);
}

function kbBloquerTout() {
    document.querySelectorAll('#kb-simulator-wrapper textarea').forEach(t => t.disabled = true);
}

function kbUpdateCount(num, min, max) {
    const val   = document.getElementById(`kb-input-t${num}`)?.value.trim() || '';
    const words = val === "" ? 0 : val.split(/\s+/).filter(w => w.length > 0).length;
    const countEl = document.getElementById(`kb-count-${num}`);
    const warnEl  = document.getElementById(`kb-warn-${num}`);
    if (!countEl) return;
    countEl.innerText = words;
    if (words > 0 && (words < min || words > max)) {
        countEl.className = "kb-error";
        warnEl.innerText = `⚠️ Objectif : ${min}-${max} mots`;
    } else if (words >= min && words <= max) {
        countEl.className = "kb-success";
        warnEl.innerText = "";
    } else {
        countEl.className = "kb-error";
        warnEl.innerText = "";
    }
}

function kbValiderEtape(num, min, max) {
    const suivante = num + 1;
    const section  = document.getElementById(`kb-section-t${suivante}`);
    if (section) {
        section.classList.remove('kb-hidden');
        document.getElementById(`kb-btn-next-${num}`).style.display = 'none';
        if (suivante === 2) {
            kbTypeWriter("kb-t2-title", kbContent.t2.title, 20, () => {
                kbTypeWriter("kb-t2-text", kbContent.t2.text, 10);
            });
        } else if (suivante === 3) {
            kbLancerTache3();
        }
        // Scroll vers le titre de l'énoncé, pas le bas de la section
        const titre = section.querySelector('.kb-instruction-box');
        const cible = titre || section;
        setTimeout(() => {
            const y = cible.getBoundingClientRect().top + window.scrollY - 80;
            window.scrollTo({ top: y, behavior: 'smooth' });
        }, 100);
        kbSauvegarderEtat();
    }
}

function kbLancerTache3() {
    kbTypeWriter("kb-t3-title", kbContent.t3.title, 20, () => {
        kbTypeWriter("kb-t3-text", kbContent.t3.text, 10, () => {
            kbTypeWriter("kb-t3-doc1-title", kbContent.t3.d1Title, 20, () => {
                kbTypeWriter("kb-t3-doc1-content", kbContent.t3.d1Text, 5, () => {
                    kbTypeWriter("kb-t3-doc2-title", kbContent.t3.d2Title, 20, () => {
                        kbTypeWriter("kb-t3-doc2-content", kbContent.t3.d2Text, 5);
                    });
                });
            });
        });
    });
}

async function kbValiderExamen() {
    const t1 = document.getElementById('kb-input-t1').value;
    const t2 = document.getElementById('kb-input-t2').value;
    const t3 = document.getElementById('kb-input-t3').value;

    document.getElementById('kb-main-container').classList.add('kb-hidden');
    document.getElementById('kb-header-timer').classList.add('kb-hidden');
    document.getElementById('kb-correction-section').classList.remove('kb-hidden');
    document.getElementById('kb-results-loader').classList.remove('kb-hidden');
    kbSauvegarderEtat();

    try {
        const response = await fetch(KB_ANALYSE_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ reponses: [t1, t2, t3], cmid: KB_CMID })
        });
        const data = await response.json();
        document.getElementById('kb-results-loader').classList.add('kb-hidden');
        if (!response.ok) {
            document.getElementById('kb-correction-display').innerHTML =
                `<div style="color:#721c24;background:#f8d7da;border:1px solid #f5c6cb;padding:20px;border-radius:8px;">
                    <h3>❌ Erreur serveur</h3>
                    <p>${data.erreur || 'Erreur inconnue (code ' + response.status + ')'}</p>
                </div>`;
            return;
        }
        document.getElementById('kb-correction-display').innerHTML = data.reponse;
        kbSauvegarderEtat(); // sauvegarder la correction aussi
    } catch (error) {
        console.error("Erreur :", error);
        document.getElementById('kb-results-loader').innerHTML =
            `<p style="color:red;">❌ Impossible de joindre le serveur. Vérifiez votre connexion.</p>`;
    }
}

// Bouton "Refaire un test" : nettoyer l'état
function kbArreterExamen() {
    if (!confirm("⚠️ Voulez-vous vraiment terminer l'examen maintenant ?\nVos réponses seront envoyées pour correction.")) return;
    kbValiderExamen();
}

function kbRefaire() {
    sessionStorage.removeItem(KB_STATE_KEY);
    window.location.reload();
}

// ============================================================
// RESTAURATION AU CHARGEMENT DE LA PAGE
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
    if (!kbRestaurerEtat()) {
        // Aucun état sauvegardé → page d'accueil normale
    }
});
</script>

<?php echo $OUTPUT->footer(); ?>
