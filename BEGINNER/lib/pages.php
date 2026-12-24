<?php
/**
 * The pages of the ianseo menu, in the order of the menu, with the lowest level that shows each
 * one until the administrator decides otherwise (settings.php).
 *
 * Novice: what a competition cannot run without. Intermediate: the usual extras. Expert: the rest.
 * A page that is not listed is shown at every level: new pages of the core, national rule sets and
 * other modules are never hidden by surprise.
 *
 * Menu titles and page names are keys of the core's own language files ("key|file" when it is not
 * the common one), so that the settings read like the menu. Paths are relative to the ianseo root;
 * one with a query string is a page of its own, told apart from the same path alone.
 *
 * @return array List of ['menu' => [title keys], 'pages' => [path => [level, name key]]]
 */
function bgn_core_menus() {
    return [
        ['menu' => ['MenuLM_Competition'], 'pages' => [
            'index.php' => [BGN_NOVICE, 'MenuLM_Open'],
            'Common/TourOff.php' => [BGN_NOVICE, 'MenuLM_Close'],
            'Tournament/TourDelete.php' => [BGN_NOVICE, 'MenuLM_Delete'],
            'Main.php' => [BGN_NOVICE, 'MenuLM_View Competition Info'],
            'Scheduler/index.php' => [BGN_NOVICE, 'MenuLM_Scheduling'],
            'Final/ManTraining.php' => [BGN_INTERMEDIATE, 'MenuLM_Training'],
            'Final/RunningEvent.php' => [BGN_EXPERT, 'MenuLM_RunningEvents'],
            'Final/FopSetup.php' => [BGN_INTERMEDIATE, 'MenuLM_Final Field of Play Layout'],
            'Language/index.php' => [BGN_NOVICE, 'MenuLM_Select Language'],
            'Tournament/TournamentImport.php' => [BGN_NOVICE, 'MenuLM_Import Tournament'],
        ]],
        ['menu' => ['MenuLM_Competition', 'MenuLM_Edit Competition Info'], 'pages' => [
            'Tournament/index.php' => [BGN_NOVICE, 'MenuLM_Competition Info'],
            'Tournament/ManLogo.php' => [BGN_NOVICE, 'MenuLM_Images'],
            'Tournament/ManSessions_kiss.php' => [BGN_NOVICE, 'MenuLM_Session'],
            'Tournament/ManStaffField.php' => [BGN_NOVICE, 'MenuLM_Field Crew'],
            'Tournament/ManDivClass.php' => [BGN_EXPERT, 'MenuLM_Divisions and Classes'],
            'Tournament/ManSubClass.php' => [BGN_EXPERT, 'MenuLM_SubClasses'],
            'Tournament/ManDistances.php' => [BGN_EXPERT, 'MenuLM_Distances'],
            'Tournament/ManTargets.php' => [BGN_EXPERT, 'MenuLM_Targets'],
        ]],
        ['menu' => ['MenuLM_Competition', 'MenuLM_Individual Final Setup'], 'pages' => [
            'Final/Individual/ListEvents.php' => [BGN_NOVICE, 'MenuLM_Manage Events'],
            'Final/PhaseDetails.php' => [BGN_INTERMEDIATE, 'MenuLM_Archers on Targets'],
            'Final/PhaseDetails.php?option=ArrowPhase' => [BGN_INTERMEDIATE, 'MenuLM_Arr4Set'],
            'Final/Individual/ManTarget.php' => [BGN_NOVICE, 'MenuLM_Target\'s Number'],
            'Final/Individual/ManSchedule.php' => [BGN_NOVICE, 'MenuLM_Scheduling'],
        ]],
        ['menu' => ['MenuLM_Competition', 'MenuLM_Team Final Setup'], 'pages' => [
            'Final/Team/ListEvents.php' => [BGN_NOVICE, 'MenuLM_Manage Events'],
            'Final/PhaseDetails.php?team=1&option=ArrowPhase' => [BGN_INTERMEDIATE, 'MenuLM_Arr4Set'],
            'Final/Team/ManTarget.php' => [BGN_NOVICE, 'MenuLM_Target\'s Number'],
            'Final/Team/ManSchedule.php' => [BGN_NOVICE, 'MenuLM_Scheduling'],
        ]],
        ['menu' => ['MenuLM_Competition', 'RoundRobinSetup|RoundRobin'], 'pages' => [
            'Modules/RoundRobin/Setup.php' => [BGN_NOVICE, 'RoundRobinSetup|RoundRobin'],
            'Modules/RoundRobin/Grouping.php' => [BGN_NOVICE, 'GroupAssignment|RoundRobin'],
            'Modules/RoundRobin/Targets.php' => [BGN_NOVICE, 'TargetAssignment|RoundRobin'],
        ]],
        ['menu' => ['MenuLM_Competition', 'MenuLM_Security'], 'pages' => [
            'Tournament/BlockTour.php' => [BGN_EXPERT, 'MenuLM_Lock setup'],
            'Tournament/AccessControlList/index.php' => [BGN_EXPERT, 'MenuLM_Lock manage'],
        ]],
        ['menu' => ['MenuLM_Competition', 'MenuLM_Final report'], 'pages' => [
            'Tournament/FinalReport/index.php' => [BGN_EXPERT, 'MenuLM_EditFinalReport'],
            'Tournament/FinalReport/PDFReport.php' => [BGN_EXPERT, 'MenuLM_PrintFinalReport'],
            'Tournament/FinalReport/PDFCheckList.php' => [BGN_EXPERT, 'MenuLM_CheckList'],
        ]],
        ['menu' => ['MenuLM_Competition', 'MenuLM_Export'], 'pages' => [
            'Tournament/TournamentExport.php?Complete=1' => [BGN_NOVICE, 'MenuLM_Export Tournament Photo'],
            'Tournament/Export2Fitarco.php' => [BGN_EXPERT, 'Export2Fitarco|Tournament'],
            'Tournament/TournamentExport.php' => [BGN_EXPERT, 'MenuLM_Export Tournament'],
            'Partecipants/EntriesExchange.php' => [BGN_EXPERT, 'MenuLM_Export Entries'],
            'Modules/OdsExport/' => [BGN_EXPERT, 'MenuLM_OdsExport'],
        ]],
        ['menu' => ['MenuLM_Competition', 'MenuLM_Send to ianseo.net'], 'pages' => [
            'Tournament/SetCredentials.php' => [BGN_NOVICE, 'MenuLM_Set on-line codes'],
            'Tournament/UploadResults.php' => [BGN_NOVICE, 'MenuLM_Send'],
            'Modules/UpdateWeb/UpdateWeb.php' => [BGN_EXPERT, 'MenuLM_UpdateWeb'],
        ]],
        ['menu' => ['MenuLM_Participants'], 'pages' => [
            'Partecipants/index.php' => [BGN_NOVICE, 'MenuLM_List (Simple)'],
            'Partecipants/ManEventAccess.php' => [BGN_INTERMEDIATE, 'MenuLM_Athletes Participation to Ind/Team Event'],
            'Partecipants/ManStatus.php' => [BGN_INTERMEDIATE, 'MenuLM_Athlete Status Management'],
            'Partecipants/ManIrmStatus.php' => [BGN_INTERMEDIATE, 'MenuLM_IrmManagement'],
            'Partecipants/PrintOutStat.php' => [BGN_INTERMEDIATE, 'MenuLM_Statistics'],
            'Modules/Speaker/participants.php' => [BGN_INTERMEDIATE, 'MenuLM_Speaker'],
        ]],
        ['menu' => ['MenuLM_Participants', 'MenuLM_Target'], 'pages' => [
            'Partecipants/SetTarget_default.php' => [BGN_INTERMEDIATE, 'MenuLM_Manual Assignment'],
            'Partecipants/SetTarget_auto.php' => [BGN_INTERMEDIATE, 'MenuLM_Draw'],
            'Partecipants/MoveSession.php' => [BGN_EXPERT, 'MenuLM_MoveSession'],
            'Partecipants/MoveTarget.php' => [BGN_EXPERT, 'MenuLM_MoveTarget'],
            'Partecipants/TargetFromRank.php' => [BGN_EXPERT, 'MenuLM_TargetFromRank'],
            'Partecipants/DeleteTarget.php' => [BGN_INTERMEDIATE, 'MenuLM_DeleteTarget'],
            'Modules/DragDropTarget/Qualification/index.php' => [BGN_NOVICE, 'MenuLM_DragDropTarget'],
        ]],
        ['menu' => ['MenuLM_Participants', 'MenuLM_Accreditation'], 'pages' => [
            'Accreditation/index.php' => [BGN_EXPERT, 'MenuLM_Accreditation'],
            'Accreditation/AccreditationPicture.php' => [BGN_EXPERT, 'TakePicture|Tournament'],
            'Accreditation/ManagePrices.php' => [BGN_EXPERT, 'MenuLM_Fees setup'],
            'Accreditation/ManagePays.php' => [BGN_EXPERT, 'MenuLM_Athlets fees status'],
            'Accreditation/Colors.php' => [BGN_EXPERT, 'MenuLM_Accreditation colors management'],
            'Accreditation/IdCards.php' => [BGN_INTERMEDIATE, 'MenuLM_PrintBadges'],
            'Accreditation/PrintOut.php' => [BGN_EXPERT, 'MenuLM_Printout'],
            'Accreditation/GateSituation.php' => [BGN_EXPERT, 'MenuLM_GateSituation'],
            'Accreditation/GateControl.php' => [BGN_EXPERT, 'MenuLM_GateControl'],
            'Accreditation/QRcodes.php' => [BGN_EXPERT, 'MenuLM_QrCodesGates'],
        ]],
        ['menu' => ['MenuLM_Participants', 'MenuLM_Athletes Sync.'], 'pages' => [
            'Partecipants/LookupTableLoad.php' => [BGN_NOVICE, 'MenuLM_Athletes Sync.'],
            'Partecipants/ListLoad.php' => [BGN_NOVICE, 'MenuLM_ListLoad'],
            'Partecipants/Discrepancies.php' => [BGN_EXPERT, 'MenuLM_AthletesDiscrepancies'],
            'Partecipants/ChangeNationsNames.php' => [BGN_INTERMEDIATE, 'MenuLM_ChangeNationsNames'],
            'Tournament/Countries.php' => [BGN_INTERMEDIATE, 'TourCountries|Tournament'],
        ]],
        ['menu' => ['MenuLM_Qualification'], 'pages' => [
            'Qualification/ExportTSV.php' => [BGN_EXPERT, 'MenuLM_Export Text File'],
            'Qualification/PrintScore.php' => [BGN_NOVICE, 'MenuLM_Scorecard Printout'],
            'Accreditation/IdCards.php?CardType=Q' => [BGN_EXPERT, 'MenuLM_NewBacknumbers'],
            'Qualification/RankPersonal1.php' => [BGN_EXPERT, 'MenuLM_Personal Rank'],
            'Qualification/PrnIndividual.php' => [BGN_EXPERT, 'SubClassRank|Tournament'],
            'Qualification/PrintOut.php' => [BGN_INTERMEDIATE, 'MenuLM_Category Result List'],
            'Qualification/PrintOutAbs.php' => [BGN_NOVICE, 'MenuLM_Qualification Round'],
            'Modules/Speaker/qualification.php' => [BGN_INTERMEDIATE, 'MenuLM_Speaker'],
        ]],
        ['menu' => ['MenuLM_Qualification', 'MenuLM_Input Score'], 'pages' => [
            'Qualification/index.php' => [BGN_INTERMEDIATE, 'MenuLM_Standard Table'],
            'Qualification/index_all.php' => [BGN_NOVICE, 'MenuLM_Extended Table'],
            'Qualification/WriteArrows.php' => [BGN_EXPERT, 'MenuLM_Arrow by Arrow (Advanced user)'],
            'Qualification/WriteScoreCard.php' => [BGN_INTERMEDIATE, 'MenuLM_Arrow by Arrow (Scorecards)'],
            'Qualification/CheckTargetUpdate.php' => [BGN_EXPERT, 'MenuLM_Check Data Update'],
            'Qualification/SnapshotConf.php' => [BGN_EXPERT, 'SnapshotConf'],
            'Modules/Barcodes/GetScoreBarCode.php' => [BGN_NOVICE, 'MenuLM_GetScoreBarcode'],
            'Modules/Barcodes/GetScoreBarCodeReport.php' => [BGN_INTERMEDIATE, 'MenuLM_GetScoreBarcodeReport'],
        ]],
        ['menu' => ['MenuLM_Eliminations'], 'pages' => [
            'Elimination/PrintScore.php' => [BGN_NOVICE, 'MenuLM_Scorecard Printout'],
            'Accreditation/IdCards.php?CardType=E' => [BGN_EXPERT, 'MenuLM_NewBacknumbers'],
            'Elimination/SetTarget.php' => [BGN_NOVICE, 'MenuLM_Target Assignment'],
            'Elimination/index.php' => [BGN_NOVICE, 'MenuLM_Standard Table'],
            'Elimination/WriteArrows.php' => [BGN_EXPERT, 'MenuLM_Arrow by Arrow (Advanced user)'],
            'Elimination/WriteScoreCard.php' => [BGN_INTERMEDIATE, 'MenuLM_Arrow by Arrow (Scorecards)'],
            'Elimination/PrintOut.php' => [BGN_NOVICE, 'MenuLM_Printout'],
            'Modules/Barcodes/GetElimScoreBarCode.php' => [BGN_NOVICE, 'MenuLM_GetScoreBarcode'],
            'Modules/Speaker/elimination.php' => [BGN_INTERMEDIATE, 'MenuLM_Speaker'],
        ]],
        ['menu' => ['R-Session|Tournament'], 'pages' => [
            'Modules/RoundRobin/AbsRobin.php' => [BGN_NOVICE, 'DifferentEventSoManagementButton|RoundRobin'],
            'Modules/RoundRobin/PrintScore.php' => [BGN_NOVICE, 'MenuLM_Scorecard Printout'],
            'Modules/RoundRobin/InsertPoint.php' => [BGN_NOVICE, 'MenuLM_Data insert (Table view)'],
            'Modules/RoundRobin/Spotting.php' => [BGN_EXPERT, 'MenuLM_Spotting'],
            'Modules/RoundRobin/PrintOut.php' => [BGN_NOVICE, 'MenuLM_Printout'],
            'Modules/Barcodes/GetRobinScoreBarCode.php' => [BGN_NOVICE, 'MenuLM_GetScoreBarcode'],
            'Modules/Speaker/robin.php' => [BGN_INTERMEDIATE, 'MenuLM_Speaker'],
        ]],
        ['menu' => ['MenuLM_Individual Finals'], 'pages' => [
            'Final/Individual/AbsIndividual.php' => [BGN_NOVICE, 'MenuLM_Check shoot-off before final phases'],
            'Qualification/PrnShootoff.php' => [BGN_EXPERT, 'MenuLM_PrnShootOff'],
            'Final/ExportTSV.php' => [BGN_EXPERT, 'MenuLM_Export Text File'],
            'Final/Individual/PrintScore.php' => [BGN_NOVICE, 'MenuLM_Scorecard Printout'],
            'Accreditation/IdCards.php?CardType=I' => [BGN_EXPERT, 'MenuLM_NewBacknumbers'],
            'Final/Individual/InsertPoint_Bra.php' => [BGN_NOVICE, 'MenuLM_Data insert (Bracket view)'],
            'Final/Individual/InsertPoint1.php' => [BGN_INTERMEDIATE, 'MenuLM_Data insert (Table view)'],
            'Final/WriteArrows.php' => [BGN_EXPERT, 'MenuLM_Arrow by Arrow (Advanced user)'],
            'Final/SwapMatches.php' => [BGN_EXPERT, 'MenuLM_Swaps'],
            'Final/Spotting.php' => [BGN_EXPERT, 'MenuLM_Spotting'],
            'Modules/Barcodes/GetFinScoreBarCode.php' => [BGN_NOVICE, 'MenuLM_GetScoreBarcode'],
            'Modules/Speaker/index.php' => [BGN_INTERMEDIATE, 'MenuLM_Speaker'],
        ]],
        ['menu' => ['MenuLM_Team Finals'], 'pages' => [
            'Final/Team/AbsTeam.php' => [BGN_NOVICE, 'MenuLM_Check shoot-off before final phases'],
            'Final/Team/PrintScore.php' => [BGN_NOVICE, 'MenuLM_Scorecard Printout'],
            'Accreditation/IdCards.php?CardType=T' => [BGN_EXPERT, 'MenuLM_NewBacknumbers'],
            'Final/Team/ChangeComponents.php' => [BGN_INTERMEDIATE, 'MenuLM_Change Components'],
            'Final/Team/InsertPoint_Bra.php' => [BGN_NOVICE, 'MenuLM_Data insert (Bracket view)'],
            'Final/Team/InsertPoint1.php' => [BGN_INTERMEDIATE, 'MenuLM_Data insert (Table view)'],
        ]],
        ['menu' => ['MenuLM_Printout'], 'pages' => [
            'Partecipants/PrintOut.php' => [BGN_NOVICE, 'MenuLM_Participant Lists'],
            'Final/PrintOut.php' => [BGN_NOVICE, 'MenuLM_Final Rounds'],
            'Tournament/PrintoutComments.php' => [BGN_EXPERT, 'MenuLM_Header for Result Printouts'],
            'Tournament/ManAwards.php' => [BGN_INTERMEDIATE, 'MenuLM_ManAwards'],
            'Tournament/PDFAward-check.php' => [BGN_EXPERT, 'MenuLM_CheckAwards'],
            'Tournament/PDFAward-Positions.php' => [BGN_EXPERT, 'MenuLM_PrintAwardsPositions'],
            'Tournament/PDFAward.php' => [BGN_INTERMEDIATE, 'MenuLM_PrintAwards'],
            'Common/Sign' => [BGN_NOVICE, 'MenuLM_Print Sign'],
            'Modules/Average/' => [BGN_EXPERT, 'MenuLM_SelectionRank'],
        ]],
        ['menu' => ['MenuLM_HTT'], 'pages' => [
            'HHT/Configuration.php' => [BGN_EXPERT, 'MenuLM_HTT Communication Setup'],
            'HHT/InitHTT.php' => [BGN_EXPERT, 'MenuLM_HTT Setup'],
            'HHT/InitAthletes.php' => [BGN_EXPERT, 'MenuLM_Athletes Setup'],
            'HHT/InitScores.php' => [BGN_EXPERT, 'MenuLM_Scores Setup'],
            'HHT/Sequence.php' => [BGN_EXPERT, 'MenuLM_Setup HTT Sequence'],
            'HHT/Collect.php' => [BGN_EXPERT, 'MenuLM_Collect Data'],
            'HHT/GetInfo.php' => [BGN_EXPERT, 'MenuLM_Get Info'],
        ]],
        ['menu' => ['ISKMenuHeader'], 'pages' => [
            'Api/ISK-NG/Devices.php' => [BGN_NOVICE, 'ISK-Configuration'],
            'Api/ISK-NG/Results.php' => [BGN_NOVICE, 'ISK-Results'],
            'Api/ISK-NG/FieldMonitor.php' => [BGN_INTERMEDIATE, 'FieldMonitor|Api'],
            'Api/ISK-NG/DevicesInfo.php' => [BGN_INTERMEDIATE, 'MenuLM_Get Info'],
            'Api/ISK-NG/QRcodes.php' => [BGN_INTERMEDIATE, 'ISK-AppQrCode|Api'],
            'Api/ISK-NG/ManualDataDownload.php' => [BGN_INTERMEDIATE, 'ISK-GetQRData'],
            'Api/ISK-NG/TargetRequests.php' => [BGN_INTERMEDIATE, 'TargetRequests-Printout|Api'],
            'Api/ISK-NG/TargetDistanceRequests.php' => [BGN_INTERMEDIATE, 'TargetScoring-Printout|Api'],
            'Api/ISK-NG/Sessions.php' => [BGN_NOVICE, 'ManageLockedSessions|Api'],
            'Api/ISK-NG/RankCalcSettings.php' => [BGN_EXPERT, 'RankCalcSettings|Api'],
            'Api/ISK-NG/DeviceGrouping.php' => [BGN_INTERMEDIATE, 'API-DeviceGrouping|Api'],
        ]],
        ['menu' => ['MenuLM_Output'], 'pages' => [
            'TV/' => [BGN_INTERMEDIATE, 'MenuLM_TV Output'],
            'TV/ChannelSetup.php' => [BGN_INTERMEDIATE, 'MenuLM_TV Channels'],
            'Final/Viewer/' => [BGN_EXPERT, 'MenuLM_Spotting'],
            'Final/ShowTVScore.php' => [BGN_EXPERT, 'MenuLM_ShowTvLiveScore'],
            'tv.php' => [BGN_INTERMEDIATE, 'MenuLM_TV Channels'],
            'Modules/Boinx/ManageTVFlags.php' => [BGN_EXPERT, 'MenuLM_ManageTvFlags'],
            'Modules/Boinx/ShowTVFlags.php' => [BGN_EXPERT, 'MenuLM_ShowTvFlags'],
        ]],
        ['menu' => ['MenuLM_Modules'], 'pages' => [
            'Tournament/SetupDefaults.php' => [BGN_NOVICE, 'MenuLM_QuickSetupConfig'],
            'Update/' => [BGN_NOVICE, 'MenuLM_Update'],
        ]],
        ['menu' => ['HELP'], 'pages' => [
            'Modules/Help/RepairTables.php' => [BGN_EXPERT, 'HELP-RepairTables'],
        ]],
        // Added by the French rule set, under a name of its own.
        ['menu' => [], 'pages' => ['Modules/Sets/FR/Modules/AutresTirs/PrnAutresTirs.php' => [BGN_NOVICE, '']]],
    ];
}
