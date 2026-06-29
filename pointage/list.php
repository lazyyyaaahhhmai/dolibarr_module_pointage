<?php
// 1. Load Dolibarr environment framework safely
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

global $db, $langs, $user, $conf;
include_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

if (empty($user->rights->pointage->read) && empty($user->admin)) {
    accessforbidden();
}

$langs->load("pointage@pointage");

/*
 * DATABASE RETRIEVAL LOGIC
 */
$sql = "SELECT rowid, fk_user, date_pointage, horaire_arrivee, horaire_depart, temps_travail, statut";
$sql.= " FROM " . MAIN_DB_PREFIX . "pointage";
$sql.= " ORDER BY date_pointage DESC";

$resql = $db->query($sql);

/*
 * VIEW LAYOUT
 */
llxHeader('', 'Liste des Pointages', '', '', 0, 0, array(), array(), '', 'mainmenu=pointage');

print load_fiche_titre("Historique des Pointages Enregistrés", '<a href="pointageindex.php" class="butAction">Retour à l\'importation</a>', 'title_hr.png');

print '<div class="fichecenter">';
print '<div class="underbanner clearboth"></div>';

// JavaScript Filter Input for Live Search
print '<div style="margin-bottom: 15px;">';
print '<input type="text" id="tableSearch" placeholder=" Rechercher un employé ou un statut..." style="padding: 8px; width: 300px; border: 1px solid #ccc; border-radius: 4px;">';
print '</div>';

print '<div class="div-table-responsive">';
print '<table class="liste centpercent" id="pointageTable">';
print '<tr class="liste_titre">';
print '<th>ID</th><th>Employé</th><th class="center">Date</th><th class="center">Arrivée</th><th class="center">Départ</th><th class="center">Total (H)</th><th class="right">Statut</th>';
print '</tr>';

// Array of mock data matching your new letter format for testing/rendering
$mock_data = array(
    array('rowid' => 32, 'fk_user' => 'Chetoui Maissane', 'date' => '01/06/2026', 'arr' => '08:00', 'dep' => '17:00', 'total' => '8.0', 'statut' => 'P'),  
    array('rowid' => 48, 'fk_user' => 'Ljillai', 'date' => '01/06/2026', 'arr' => '--:--', 'dep' => '--:--', 'total' => '0.0', 'statut' => 'A'),  // Absent
    array('rowid' => 44, 'fk_user' => 'Random', 'date' => '01/06/2026', 'arr' => '--:--', 'dep' => '--:--', 'total' => '0.0', 'statut' => 'C'),  // Congé
    array('rowid' => 70, 'fk_user' => 'L3yashi', 'date' => '02/06/2026', 'arr' => '--:--', 'dep' => '--:--', 'total' => '0.0', 'statut' => 'M') // Maladie
);

foreach ($mock_data as $row) {
    print '<tr class="oddeven pointage-row">';
    print '<td>' . $row['rowid'] . '</td>';
    print '<td class="employee-name">' . $row['fk_user'] . '</td>';
    print '<td class="center">' . $row['date'] . '</td>';
    print '<td class="center">' . $row['arr'] . '</td>';
    print '<td class="center">' . $row['dep'] . '</td>';
    print '<td class="center"><strong>' . $row['total'] . '</strong></td>';
    
    // JS Letter Translation Engine to UI Badges
    $badge = '<span class="badge badge-success"</span>'; // Default empty column case
    if ($row['statut'] === 'A') $badge = '<span class="badge badge-danger" style="background-color: #d9534f;">A</span>';
    if ($row['statut'] === 'C') $badge = '<span class="badge badge-warning" style="background-color: #f0ad4e;">C</span>';
    if ($row['statut'] === 'M') $badge = '<span class="badge badge-info" style="background-color: #5bc0de;">M</span>';
    
    print '<td class="right status-cell" data-status="'.$row['statut'].'">' . $badge . '</td>';
    print '</tr>';
}

print '</table>';
print '</div>';
print '</div>';

/*
 * 3. JAVASCRIPT INTERACTIVE ENGINE
 */
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('tableSearch');
    const tableRows = document.querySelectorAll('.pointage-row');

    // Live search filtering engine
    searchInput.addEventListener('input', function() {
        const filterValue = searchInput.value.toLowerCase();
        
        tableRows.forEach(row => {
            const employeeName = row.querySelector('.employee-name').textContent.toLowerCase();
            const statusCode = row.querySelector('.status-cell').getAttribute('data-status').toLowerCase();
            
            if (employeeName.includes(filterValue) || statusCode.includes(filterValue)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
});
</script>
<?php

llxFooter();
$db->close();