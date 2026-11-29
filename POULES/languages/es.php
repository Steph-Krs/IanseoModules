<?php
/**
 * Spanish strings of the commentator view. Keys missing here fall back to the
 * English file, which holds the reference list. Vocabulary of the ianseo core:
 * grupo (pool), serie (round), tanda, diana, puntos de set, desempate.
 */

// Menu and update page
$lang['MenuTitle'] = 'Grupos — lo que está en juego y clasificación en directo';
$lang['MenuView'] = 'Vista del comentarista';
$lang['MenuUpdate'] = 'Actualizar el módulo';
$lang['UpdateTitle'] = 'Grupos — actualización del módulo';
$lang['BackToView'] = 'Volver a la vista del comentarista';

// Page frame and settings
$lang['PageTitle'] = 'Grupos — vista del comentarista';
$lang['Settings'] = 'Ajustes';
$lang['HomeTitle'] = 'Menú de ianseo';
$lang['PrefQ'] = 'Plazas de clasificación';
$lang['PrefQLabel'] = 'Nombre de la fase siguiente';
$lang['PrefR'] = 'Plazas de descenso';
$lang['PrefRefresh'] = 'Actualizar cada';
$lang['SecondsUnit'] = 's';
$lang['PrefAlt'] = 'Alternar las pruebas (20 s)';
$lang['DefaultQLabel'] = 'semifinales';
$lang['Standings'] = 'Clasificación';
$lang['LastResults'] = 'Últimos resultados';
$lang['SortTitle'] = 'Cambiar el orden de los encuentros';

// Standings
$lang['ColTeam'] = 'Equipo';
$lang['ColPlayed'] = 'J';
$lang['ColWon'] = 'G';
$lang['ColLost'] = 'P';
$lang['ColPts'] = 'Pts';
$lang['ColMax'] = 'Máx';
$lang['ColCanFinish'] = 'Puede acabar';
$lang['Tb1Title'] = 'Primer criterio de desempate';
$lang['Tb2Title'] = 'Segundo criterio de desempate';
$lang['TbSetsWon'] = 'Sets G';
$lang['TbEndsWon'] = 'Tandas G';
$lang['TbSetsPlus'] = 'Sets +';
$lang['TbEndsPlus'] = 'Tandas +';
$lang['TbScore'] = 'Puntuación';
$lang['TbDiff'] = 'Dif';
$lang['TbOther'] = 'Desemp.';
$lang['BadgeFirst'] = '1.º DEL GRUPO';
$lang['BadgeQualified'] = 'CLASIFICADO';
$lang['BadgeRace'] = 'EN CARRERA';
$lang['BadgeRelegated'] = 'DESCENDIDO';
$lang['BadgeThreat'] = 'AMENAZADO';
$lang['BadgeOut'] = 'FUERA DE CARRERA';

// Round banner, matches and stakes
$lang['NoPools'] = 'No hay ningún grupo de round robin por equipos en esta competición.';
$lang['PoolDone'] = 'Grupo terminado';
$lang['FinalOnly'] = '— clasificación final';
$lang['FinalTopN'] = '— clasificación final · los {$a[n]} primeros pasan a {$a[label]}';
$lang['RoundOf'] = 'Serie {$a[r]} / {$a[n]}';
$lang['LiveCount1'] = '1 encuentro en curso';
$lang['LiveCountN'] = '{$a} encuentros en curso';
$lang['StartAt'] = 'inicio previsto a las {$a}';
$lang['TopNGo'] = 'Los {$a[n]} primeros pasan a {$a[label]}';
$lang['BottomNOut'] = 'Los {$a} últimos descienden';
$lang['RoundNext'] = 'Próxima serie';
$lang['RoundLive'] = 'Serie en curso';
$lang['SortedByTarget'] = '— por diana';
$lang['SortedByStake'] = '— encuentros ordenados por importancia';
$lang['SortByStake'] = 'Ordenar por importancia';
$lang['SortByTarget'] = 'Ordenar por diana';
$lang['NoMatch'] = 'Ningún encuentro.';
$lang['AllDone'] = 'Todos los encuentros del grupo han terminado.';
$lang['NoRoundDone'] = 'Ninguna serie terminada todavía.';
$lang['TargetLbl'] = 'Diana';
$lang['VsShort'] = 'vs';
$lang['StakeDuelQ'] = 'Duelo directo por {$a}';
$lang['StakePlaysQ'] = '{$a[team]} se juega su plaza en {$a[label]}';
$lang['StakeQIfWin'] = '{$a} clasificado si gana';
$lang['StakeDuelR'] = 'Duelo directo por la permanencia';
$lang['StakePlaysR'] = '{$a} se juega la permanencia';
$lang['StakeRIfWin'] = '{$a} salvado si gana';
$lang['StakeFirst'] = 'El primer puesto del grupo puede decidirse aquí';
$lang['StakeNone'] = 'Sin consecuencia directa en la clasificación';
$lang['Foot'] = 'Actualizado {$a[time]} · actualización automática cada {$a[s]} s · «Máx» = puntos aún alcanzables · «Puede acabar» = intervalo de puestos finales matemáticamente posible';

// Team sheet: panel and tabs
$lang['Close'] = 'Cerrar';
$lang['TabPool'] = 'En este grupo';
$lang['TabPotential'] = 'Potencial';
$lang['Loading'] = 'Cargando…';
$lang['LoadError'] = 'No se han podido cargar los datos.';
$lang['NoData'] = 'No hay datos para este equipo.';

// Team sheet: in this pool
$lang['PtsN'] = '{$a} pts';
$lang['RecordWL'] = '{$a[w]} G · {$a[l]} P';
$lang['TiesN'] = '{$a} E';
$lang['CanFinish'] = 'Aún puede acabar {$a}';
$lang['MaxPts'] = '{$a} pts como máximo';
$lang['HStakes'] = 'Lo que está en juego';
$lang['SayDone'] = 'Grupo terminado para este equipo: {$a}.';
$lang['SayQualified'] = 'Clasificado para {$a}.';
$lang['SayQualOut'] = 'Ya no puede llegar a {$a}.';
$lang['SayQualDepends'] = 'Aunque lo gane todo, su plaza en {$a} depende de otros resultados.';
$lang['SayQualWins'] = 'Clasificado para {$a[label]} con {$a[wins]} en {$a[left]}.';
$lang['SayQualAll'] = 'Clasificado para {$a[label]} si gana {$a[left]}.';
$lang['SayFirstSecured'] = 'Asegurado el primer puesto del grupo.';
$lang['SayFirstDepends'] = 'Aún puede acabar primero del grupo, pero depende de otros resultados.';
$lang['SayFirstWins'] = 'Primer puesto del grupo asegurado con {$a[wins]} en {$a[left]}.';
$lang['SayFirstAll'] = 'Primer puesto del grupo asegurado si gana {$a[left]}.';
$lang['SayRelegated'] = 'Descendido.';
$lang['SaySafeDepends'] = 'Aunque lo gane todo, su permanencia depende de otros resultados.';
$lang['SaySafeWins'] = 'Permanencia asegurada con {$a[wins]} en {$a[left]}.';
$lang['SaySafeAll'] = 'Permanencia asegurada si gana {$a[left]}.';
$lang['Wins1'] = '1 victoria';
$lang['WinsN'] = '{$a} victorias';
$lang['Left1'] = 'su último encuentro';
$lang['LeftN'] = 'sus {$a} últimos encuentros';
$lang['HForm'] = 'Forma';
$lang['FormW'] = 'G';
$lang['FormL'] = 'P';
$lang['FormT'] = 'E';
$lang['RoundN'] = 'Serie {$a}';
$lang['StreakWin1'] = '1 victoria seguida';
$lang['StreakWinN'] = '{$a} victorias seguidas';
$lang['StreakLoss1'] = '1 derrota seguida';
$lang['StreakLossN'] = '{$a} derrotas seguidas';
$lang['HShooting'] = 'Tiro en este grupo';
$lang['KAvgArrow'] = 'Puntos por flecha';
$lang['KAvgEnd'] = 'Puntos por tanda';
$lang['KTens'] = '10 y X';
$lang['XN'] = '{$a} X';
$lang['KLow'] = 'Flechas de 7 o menos';
$lang['KBestEnd'] = 'Mejor tanda';
$lang['KWorstEnd'] = 'Tanda más floja';
$lang['KEnds'] = 'Tandas';
$lang['EndsWTL'] = '{$a[w]} ganadas · {$a[t]} empatadas · {$a[l]} perdidas';
$lang['KFirstEnd'] = 'Primera tanda ganada';
$lang['KSets'] = 'Puntos de set (a favor–en contra)';
$lang['KPoints'] = 'Puntos por encuentro (a favor–en contra)';
$lang['BestAvg'] = 'Mejor media del grupo';
$lang['NthAvg'] = '{$a} en media del grupo';
$lang['SayShootBetter'] = '{$a[shoot]}, pero {$a[rank]} en la clasificación: merece más.';
$lang['SayShootWorse'] = 'Solo {$a[shoot]}, pero {$a[rank]} en la clasificación: gana más de lo que su tiro deja esperar.';
$lang['SayShootSame'] = '{$a[shoot]}, {$a[rank]} en la clasificación: acorde con su tiro.';
$lang['HCharacter'] = 'Carácter';
$lang['SayClose'] = 'Encuentros ajustados: {$a[w]} G – {$a[l]} P.';
$lang['SayComeback1'] = 'Ha ganado 1 encuentro tras ir por detrás.';
$lang['SayComebackN'] = 'Ha ganado {$a} encuentros tras ir por detrás.';
$lang['SayBlown1'] = 'Ha perdido 1 encuentro que iba ganando.';
$lang['SayBlownN'] = 'Ha perdido {$a} encuentros que iba ganando.';
$lang['SayShootOff'] = 'Desempates: {$a[w]} G – {$a[l]} P.';
$lang['NothingSpecial'] = 'Nada especial por ahora.';
$lang['HPlayed'] = 'Encuentros disputados';
$lang['HRemaining'] = 'Por disputar';
$lang['ColRound'] = 'Serie';
$lang['ColOpponent'] = 'Rival';
$lang['ColScore'] = 'Resultado';
$lang['ColAvg'] = 'Pts/flecha';
$lang['ColTime'] = 'Hora';
$lang['ColOppRank'] = 'Rival ahora';
$lang['SayCalendarHard'] = 'Calendario difícil: puesto medio de sus rivales restantes {$a}.';
$lang['SayCalendarEasy'] = 'Calendario favorable: puesto medio de sus rivales restantes {$a}.';
$lang['SayCalendarMid'] = 'Calendario equilibrado: puesto medio de sus rivales restantes {$a}.';

// Team sheet: potential
$lang['ThisCompetition'] = 'Esta competición';
$lang['BasedOn'] = 'Según: {$a}';
$lang['NoRefs'] = 'Ninguna competición de referencia elegida.';
$lang['ChooseRefs'] = 'Competiciones de referencia…';
$lang['RefsSuggested'] = 'Propuesta: la misma competición de la temporada pasada. Abra la lista para confirmarla o cambiarla.';
$lang['HPotential'] = 'Potencial';
$lang['PerArrow'] = 'puntos por flecha esperados';
$lang['PotFull'] = 'Media de las medias de sus {$a[n]} mejores arqueros.';
$lang['PotPartial'] = 'Solo {$a[n]} de los {$a[of]} arqueros de un equipo tienen puntuaciones: estimación parcial.';
$lang['PotRank'] = '{$a[rank]} en potencial del grupo (de {$a[of]}).';
$lang['PotUnknown'] = 'Ninguno de sus arqueros tiene puntuación en las competiciones de referencia.';
$lang['SayAbovePot'] = 'Tira a {$a[avg]} por flecha en este grupo: por encima de su potencial ({$a[diff]}).';
$lang['SayBelowPot'] = 'Tira a {$a[avg]} por flecha en este grupo: por debajo de su potencial ({$a[diff]}).';
$lang['SayAtPot'] = 'Tira a {$a[avg]} por flecha en este grupo: a la altura de su potencial ({$a[diff]}).';
$lang['HArchers'] = 'Arqueros';
$lang['NoArchers'] = 'No se ha encontrado ningún arquero para este equipo.';
$lang['Declared'] = 'En el equipo inscrito';
$lang['ArcherAvg'] = 'media {$a[mean]} · mejor {$a[best]} por flecha';
$lang['NoRounds'] = 'sin puntuación en las competiciones de referencia';
$lang['NatOutdoor'] = 'Ranking nacional aire libre: {$a[rank]} / {$a[of]} (media {$a[avg]})';
$lang['NatIndoor'] = 'Ranking nacional sala: {$a[rank]} / {$a[of]} (media {$a[avg]})';
$lang['HHistory'] = 'Trayectoria del club';
$lang['NoHistory'] = 'Ningún resultado del club en las competiciones de referencia.';
$lang['ColCompetition'] = 'Competición';
$lang['ColRank'] = 'Puesto final';
$lang['ColRecord'] = 'Encuentros';
$lang['HMeetings'] = 'Enfrentamientos anteriores con los equipos de este grupo';
$lang['NoMeetings'] = 'Ningún enfrentamiento anterior en las competiciones de referencia.';
$lang['MeetSummary'] = '{$a[w]} G – {$a[l]} P';
$lang['SO'] = 'desempate';
$lang['H2HLine'] = 'Ya se han enfrentado: {$a[a]} {$a[wa]} – {$a[wb]} {$a[b]} (última vez: {$a[comp]}, victoria de {$a[winner]} {$a[score]})';

// Reference competitions dialog
$lang['RefsTitle'] = 'Competiciones de referencia';
$lang['RefsLead'] = 'El potencial de los equipos, la trayectoria de los clubes y los enfrentamientos anteriores se leen únicamente en las competiciones marcadas aquí. La elección pertenece a esta competición: todos los que abren esta vista ven la misma lista.';
$lang['RefsReadOnly'] = 'Solo un organizador con permiso de escritura en los grupos puede cambiar esta lista.';
$lang['RefsCurrent'] = 'Tener en cuenta también esta competición (su clasificatoria)';
$lang['RefsNone'] = 'Ninguna competición del servidor tiene un club en común con este grupo. Busque por nombre o código más abajo.';
$lang['RefsSearch'] = 'Buscar una competición por nombre o código';
$lang['RefsNoMatch'] = 'Ninguna competición coincide.';
$lang['SharedClubs1'] = '1 club en común';
$lang['SharedClubsN'] = '{$a} clubes en común';
$lang['Cancel'] = 'Cancelar';
$lang['Save'] = 'Guardar';
$lang['SaveError'] = 'No se ha podido guardar la lista.';

// Match scorecard
$lang['SheetTitle'] = 'Hoja de puntuación — {$a}';
$lang['TargetN'] = 'Diana {$a}';
$lang['MatchLive'] = 'En curso';
$lang['MatchDone'] = 'Terminado';
$lang['MatchTodo'] = 'Aún no ha empezado';
$lang['Versus'] = 'contra';
$lang['ColEnd'] = 'Tanda';
$lang['ColArrows'] = 'Flechas';
$lang['ColTotal'] = 'Total';
$lang['ColSetPts'] = 'Pts set';
$lang['ColCumul'] = 'Acumulado';
$lang['SheetStat'] = '{$a[avg]} pts/flecha · {$a[tens]} × 10 (de ellos {$a[x]} X)';
