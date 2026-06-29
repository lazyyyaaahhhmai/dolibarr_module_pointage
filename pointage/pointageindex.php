<?php
// 1. Load Dolibarr environment framework safely
$dolibarr_nocsrfcheck = 1;

$res = 0;
if (!$res && file_exists("../main.inc.php")) {
    $res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
    $res = @include "../../main.inc.php";
}
if (!$res) {
    die("Include of main.inc.php failed.");
}

// Include required core layout and sheet-reading libraries
include_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/modules/import/modules_import.php'; // Dolibarr's import engine

// 2. Security access control
if (empty($user->rights->pointage->read) && empty($user->admin)) {
    accessforbidden();
}

// 3. Initialize core variables
$langs->load("pointage@pointage");
$form = new Form($db);
$formfile = new FormFile($db);

$action = GETPOST('action', 'aZ09');
$excel_preview_data = array();

// 4. ACTION: CONFIRM AND SAVE MODIFIED DATA TO DATABASE
if ($action == 'confirm_import') {
    $import_rows = $_POST['import_rows']; 
    
    if (!empty($import_rows) && is_array($import_rows)) {
        $db->begin(); // Start a database transaction
        $error_count = 0;
        $success_count = 0;

        foreach ($import_rows as $row) {
            $fk_user      = (int)$row['id'];
            $date_p       = $db->escape($row['date']);
            $time_arr     = $db->escape($row['arrivee']);
            $time_dep     = $db->escape($row['depart']);
            $statut_val   = $db->escape($row['statut']);

            if (empty($fk_user) || empty($date_p)) continue;

            $sql = "INSERT INTO llx_pointage (fk_user, date_pointage, time_arrivee, time_depart, statut) ";
            $sql.= " VALUES (".$fk_user.", '".$date_p."', ";
            $sql.= (!empty($time_arr) ? "'".$time_arr."'" : "NULL").", ";
            $sql.= (!empty($time_dep) ? "'".$time_dep."'" : "NULL").", ";
            $sql.= (!empty($statut_val) ? "'".$statut_val."'" : "NULL").")";

            $result = $db->query($sql);
            if (!$result) {
                $error_count++;
            } else {
                $success_count++;
            }
        }

        if ($error_count == 0) {
            $db->commit();
            setEventMessages("Succès : ".$success_count." lignes de pointage ont été enregistrées avec vos modifications.", null, 'mesgs');
        } else {
            $db->rollback();
            setEventMessages("Erreur : Impossible d'insérer les données.", null, 'errors');
        }
    }
}

// 5. ACTION: FILE UPLOAD & EXCEL PARSING ENGINE
if ($action == 'sendit') {
    $upload_dir = DOL_DATA_ROOT . '/pointage';
    if (!file_exists($upload_dir)) {
        dol_mkdir($upload_dir);
    }

    if (isset($_FILES['userfile'])) {
        $filename = $_FILES['userfile']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if ($ext !== 'xlsx' && $ext !== 'xls') {
            setEventMessages("Erreur : Seuls les fichiers Excel (.xlsx, .xls) sont autorisés.", null, 'errors');
        } else {
            $target_file = $upload_dir . '/' . dol_sanitizeFileName($filename);
            
            if (move_uploaded_file($_FILES['userfile']['tmp_name'], $target_file)) {
                setEventMessages("Fichier Excel téléversé avec succès ! Analyse du contenu...", null, 'mesgs');
                
                if (file_exists(DOL_DOCUMENT_ROOT.'/core/modules/import/import_xlsx.modules.php')) {
                    require_once DOL_DOCUMENT_ROOT.'/core/modules/import/import_xlsx.modules.php';
                    
                    $datatoimport = 'user'; 
                    $reader = new ImportXlsx($db, $datatoimport);
                                        
                    $max_rows_to_preview = 6; 
                    $reader->import_open_file($target_file, $langs);
                    
                    for ($row = 1; $row <= $max_rows_to_preview; $row++) {
                        $row_cells = $reader->import_read_record();
                        if (empty($row_cells)) break; 
                        $excel_preview_data[] = $row_cells;
                    }
                    $reader->import_close_file();
                }
            } else {
                setEventMessages("Échec du téléversement du fichier.", null, 'errors');
            }
        }
    }
}

/*
 * VIEW LAYOUT
 */
llxHeader('', 'Pointage Dashboard', '');

print load_fiche_titre("Gestion du Pointage", '', 'title_hr.png');

print '<div class="fichecenter">';
print '<div class="underbanner clearboth"></div>';

print '<table class="centpercent tableblank marginbottomonly">';
print '<tr><td class="valignmiddle">';
print '<h3>Bienvenue dans le module de Pointage</h3>';
print '<p>Téléversez le fichier .xlsx de la badgeuse, modifiez les lignes si nécessaire, puis validez l\'importation.</p>';
print '</td></tr>';
print '</table>';

print '<br>';

// TOP SECTION: FILE UPLOAD (LEFT SIDE)
print '<div class="fichehalfleft">';
print '<table class="border centpercent">';
print '<tr class="liste_titre"><th colspan="2">Importation des Horaires (Format Excel Direct)</th></tr>';

print '<form enctype="multipart/form-data" action="'.$_SERVER["PHP_SELF"].'" method="POST">';
print '<input type="hidden" name="action" value="sendit">';

if (function_exists('newToken')) {
    print '<input type="hidden" name="token" value="'.newToken().'">';
}

print '<tr class="oddeven">';
print '<td class="fieldrequired">Sélectionner le fichier .xlsx</td>';
print '<td><input type="file" name="userfile" id="userfile" accept=".xlsx, .xls" required></td>';
print '</tr>';

print '</table>';

print '<div class="tabsAction">';
print '<input type="submit" class="button" value="Analyser le fichier Excel">';
print '</div>';
print '</form>';
print '</div>'; 

// TOP SECTION: DYNAMIC EXCEL PREVIEW (RIGHT SIDE - ONLY APPEARS ON UPLOAD)
if (!empty($excel_preview_data)) {
    print '<div class="fichetwothirdright" style="margin-top: 0;">';
    
    print '<form action="'.$_SERVER["PHP_SELF"].'" method="POST">';
    print '<input type="hidden" name="action" value="confirm_import">';
    if (function_exists('newToken')) {
        print '<input type="hidden" name="token" value="'.newToken().'">';
    }

    print '<table class="noborder centpercent">';
    print '<tr class="liste_titre"><th colspan="10">Vérification & Correction des données (Éditables)</th></tr>';
    
    $formRowCounter = 0;
    foreach ($excel_preview_data as $index => $rowData) {
        $row_class = ($index === 0) ? 'liste_titre' : 'oddeven';
        print '<tr class="'.$row_class.'">';
        
        $colCounter = 0; 
        $row_id = ''; $row_date = ''; $row_arr = ''; $row_dep = ''; $row_stat = '';

        foreach ($rowData as $cellValue) {
            $clean_value = is_array($cellValue) ? (isset($cellValue['val']) ? $cellValue['val'] : '') : $cellValue;
            
            if ($index > 0) {
                if (is_numeric($clean_value)) {
                    $numeric_val = floatval($clean_value);
                    if ($colCounter == 0) $row_id = $clean_value;

                    if ($colCounter == 1 && $numeric_val > 40000) {
                        $clean_value = date('Y-m-d', (int)(($numeric_val - 25569) * 86400));
                        $row_date = $clean_value;
                    }
                    if (($colCounter == 2 || $colCounter == 3) && $numeric_val < 1) {
                        $total_seconds = (int)round($numeric_val * 86400);
                        $hours = floor($total_seconds / 3600);
                        $minutes = floor(($total_seconds % 3600) / 60);
                        $clean_value = sprintf('%02d:%02d', $hours, $minutes);
                        if ($colCounter == 2) $row_arr = $clean_value;
                        if ($colCounter == 3) $row_dep = $clean_value;
                    }
                } else {
                    if ($colCounter == 0) $row_id = $clean_value;
                    if ($colCounter == 1) $row_date = $clean_value;
                    if ($colCounter == 2) $row_arr = $clean_value;
                    if ($colCounter == 3) $row_dep = $clean_value;
                    if ($colCounter == 5) $row_stat = $clean_value;
                }

                if ($colCounter == 0) {
                    print '<td><strong>' . htmlspecialchars($clean_value) . '</strong>';
                    print '<input type="hidden" name="import_rows['.$formRowCounter.'][id]" value="'.htmlspecialchars($row_id).'"></td>';
                } elseif ($colCounter == 1) {
                    print '<td><input type="text" size="10" name="import_rows['.$formRowCounter.'][date]" value="'.htmlspecialchars($row_date).'" style="text-align:center;"></td>';
                } elseif ($colCounter == 2) {
                    print '<td><input type="text" size="5" name="import_rows['.$formRowCounter.'][arrivee]" value="'.htmlspecialchars($row_arr).'" style="text-align:center;"></td>';
                } elseif ($colCounter == 3) {
                    print '<td><input type="text" size="5" name="import_rows['.$formRowCounter.'][depart]" value="'.htmlspecialchars($row_dep).'" style="text-align:center;"></td>';
                } elseif ($colCounter == 4) {
                    print '<td><span class="opacitymedium">-</span></td>';
                } elseif ($colCounter == 5) {
                    print '<td><input type="text" size="2" name="import_rows['.$formRowCounter.'][statut]" value="'.htmlspecialchars($row_stat).'" style="text-align:center; max-length:1;"></td>';
                } else {
                    print '<td>' . htmlspecialchars($clean_value) . '</td>';
                }
            } else {
                print '<td>' . htmlspecialchars($clean_value) . '</td>';
            }
            $colCounter++; 
        }
        print '</tr>';

        if ($index > 0 && !empty($row_id)) {
            $formRowCounter++;
        }
    }
    
    print '</table>';
    print '<div class="tabsAction" style="text-align: right; margin-top: 15px;">';
    print '<input type="submit" class="button button-saved" style="background-color: #2ecc71; color: white; border-color: #27ae60;" value="Valider et Enregistrer les Modifications">';
    print '</div>';
    print '</form>';
    print '</div>';
}

print '<div class="clearboth"></div><br><br>';

// =========================================================================
// BOTTOM SECTION: HISTORICAL LOG VIEW (POWERED BY YOUR SQL QUERY!)
// =========================================================================
print '<div class="clearboth">';
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<th>Date de Pointage</th>';
print '<th>Employé (Nom & Prénom)</th>';
print '<th style="text-align:center;">Heure d\'Arrivée</th>';
print '<th style="text-align:center;">Heure de Départ</th>';
print '<th style="text-align:center;">Statut</th>';
print '</tr>';

// Execute your exact relational JOIN query string
$sql = "SELECT p.rowid, p.date_pointage, u.firstname, u.lastname, p.time_arrivee, p.time_depart, p.statut ";
$sql.= " FROM llx_pointage p ";
$sql.= " INNER JOIN llx_user u ON p.fk_user = u.rowid ";
$sql.= " ORDER BY p.date_pointage DESC, p.rowid DESC";

$resql = $db->query($sql);

if ($resql) {
    $num = $db->num_rows($resql);
    
    if ($num > 0) {
        while ($obj = $db->fetch_object($resql)) {
            print '<tr class="oddeven">';
            // Formats SQL date format YYYY-MM-DD into a standard cleaner representation
            print '<td>' . dol_print_date($db->jdate($obj->date_pointage), 'day') . '</td>';
            print '<td>' . htmlspecialchars($obj->firstname . ' ' . $obj->lastname) . '</td>';
            print '<td style="text-align:center;">' . (!empty($obj->time_arrivee) ? htmlspecialchars($obj->time_arrivee) : '--:--') . '</td>';
            print '<td style="text-align:center;">' . (!empty($obj->time_depart) ? htmlspecialchars($obj->time_depart) : '--:--') . '</td>';
            print '<td style="text-align:center;">' . (!empty($obj->statut) ? '<strong>' . htmlspecialchars($obj->statut) . '</strong>' : '<span class="opacitymedium">Normal</span>') . '</td>';
            print '</tr>';
        }
    } else {
        print '<tr><td colspan="5" class="opacitymedium" style="padding: 20px; text-align: center;">Aucun historique de pointage enregistré pour le moment.</td></tr>';
    }
    $db->free($resql);
} else {
    print '<tr><td colspan="5" style="color: red;">Erreur lors de la récupération de l\'historique.</td></tr>';
}

print '</table>';
print '</div>';

print '</div>'; // End fichecenter

llxFooter();
$db->close();