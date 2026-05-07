<?php
defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/course/moodleform_mod.php');

class mod_kbsimulator_mod_form extends moodleform_mod {

    public function definition() {
        $mform = $this->_form;

        // --- Informations générales ---
        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');

        $this->standard_intro_elements();

        // --- Paramètres KB Academy ---
        $mform->addElement('header', 'kbsettings', get_string('kbsettings', 'kbsimulator'));

        $mform->addElement('text', 'mistral_api_key',
            get_string('mistral_api_key', 'kbsimulator'), ['size' => '60']);
        $mform->setType('mistral_api_key', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('mistral_api_key', 'mistral_api_key', 'kbsimulator');
        $mform->addRule('mistral_api_key', null, 'required', null, 'client');

        // --- Durée de l'examen ---
        $durations = [30 => '30 min', 45 => '45 min', 60 => '60 min', 90 => '90 min'];
        $mform->addElement('select', 'duration_minutes',
            get_string('duration_minutes', 'kbsimulator'), $durations);
        $mform->setDefault('duration_minutes', 60);

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    // CORRECTIF : charge les données existantes dans le formulaire
    public function data_preprocessing(&$default_values) {
        parent::data_preprocessing($default_values);
        // Force le chargement de la clé API et de la durée depuis la base
        if (!empty($this->current->id)) {
            global $DB;
            $instance = $DB->get_record('kbsimulator', ['id' => $this->current->id]);
            if ($instance) {
                $default_values['mistral_api_key']  = $instance->mistral_api_key;
                $default_values['duration_minutes'] = $instance->duration_minutes;
            }
        }
    }
}
