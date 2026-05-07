<?php
defined('MOODLE_INTERNAL') || die();

function kbsimulator_add_instance($data) {
    global $DB;
    $data->timecreated  = time();
    $data->timemodified = time();

    // S'assurer que les champs personnalisés sont présents
    if (!isset($data->mistral_api_key)) {
        $data->mistral_api_key = '';
    }
    if (!isset($data->duration_minutes)) {
        $data->duration_minutes = 60;
    }

    return $DB->insert_record('kbsimulator', $data);
}

function kbsimulator_update_instance($data) {
    global $DB;
    $data->timemodified = time();
    $data->id           = $data->instance;

    if (!isset($data->mistral_api_key)) {
        $data->mistral_api_key = '';
    }
    if (!isset($data->duration_minutes)) {
        $data->duration_minutes = 60;
    }

    return $DB->update_record('kbsimulator', $data);
}

function kbsimulator_delete_instance($id) {
    global $DB;
    $DB->delete_records('kbsimulator_submissions', ['kbsimulatorid' => $id]);
    return $DB->delete_records('kbsimulator', ['id' => $id]);
}

function kbsimulator_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:         return true;
        case FEATURE_SHOW_DESCRIPTION:  return true;
        case FEATURE_BACKUP_MOODLE2:    return true;
        case FEATURE_GRADE_HAS_GRADE:   return false;
        default:                        return null;
    }
}
