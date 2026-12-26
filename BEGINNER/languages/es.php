<?php
/**
 * Spanish strings of the display levels module: keys missing here fall back
 * to English.
 */

// Module and menu
$lang['ModuleName'] = 'Niveles de visualización';
$lang['MenuTitle'] = 'Visualización: {$a}';
$lang['MenuSteps'] = 'Paso a paso…';
$lang['MenuPage'] = 'Acerca de los niveles…';
$lang['MenuUpdate'] = 'Actualización del módulo';
$lang['UpdateTitle'] = 'Niveles de visualización — Actualización';
$lang['BackToPage'] = 'Volver a los niveles';

// Levels
$lang['Level_Novice'] = 'Principiante';
$lang['Level_Intermediate'] = 'Intermedio';
$lang['Level_Expert'] = 'Experto';
$lang['About_Novice'] = 'Solo lo indispensable para el desarrollo de una competición, desde su creación hasta los resultados.';
$lang['About_Intermediate'] = 'Lo indispensable y las funciones más habituales: sorteo, acreditaciones, premios, locutor, pantallas de TV…';
$lang['About_Expert'] = 'Todo el menú de ianseo, como sin este módulo.';
$lang['ScopeBrowser'] = 'Este nivel lo guarda este navegador: cada puesto tiene el suyo, aunque varios trabajen al mismo tiempo.';
$lang['ScopeBrowserDefault'] = 'Todavía no ha elegido: este es el nivel predeterminado. Su elección la guardará este navegador, sin cambiar nada en los demás puestos.';
$lang['ScopeAccount'] = 'Este nivel está asociado a su cuenta: lo encontrará en cualquier ordenador.';
$lang['ScopeDefault'] = 'Todavía no ha elegido: este es el nivel predeterminado. Su elección quedará asociada a su cuenta, en cualquier ordenador.';
$lang['ScopeAdmin'] = 'Solo el administrador de este ianseo puede cambiarlo.';
$lang['ScopeRights'] = 'Solo cambia el menú: los permisos de acceso y los datos siguen siendo los mismos.';
$lang['DefaultTitle'] = 'Nivel predeterminado';
$lang['DefaultText'] = 'Para quienes no han elegido su propio nivel.';

// Settings of the levels
$lang['MenuSettings'] = 'Personalizar los niveles…';
$lang['SetTitle'] = 'Personalizar los niveles';
$lang['SetLead'] = 'Para cada página, elija el primer nivel que la muestra en su menú. Una página en Principiante la ven todos; una página en Experto solo aparece en el menú completo.';
$lang['SetNotes'] = 'Se aplica a todos los usuarios de este ianseo. Experto muestra siempre todo el menú de ianseo. Para un principiante, las fases finales aparecen cuando la competición las tiene, y una entrada pendiente del organizador nunca se oculta.';
$lang['SetDefault'] = '(original: {$a})';
$lang['SetChanged'] = 'Modificadas: {$a}';
$lang['SetNational'] = 'Reglamentos nacionales';
$lang['SetOthers'] = 'Páginas de los demás módulos';
$lang['SetOthersText'] = 'Visibles en todos los niveles, salvo que decida otra cosa.';
$lang['SetOthersOpen'] = 'Visibles en todos los niveles, salvo que decida otra cosa. Abra una competición para ver también las páginas que solo existen en ella.';
$lang['SetAbsent'] = 'Modificadas, pero ausentes del menú actual';
$lang['SetSave'] = 'Guardar';
$lang['SetReset'] = 'Volver a los niveles originales';
$lang['SetSaved'] = 'Guardado.';

// Steps
$lang['StepsTitle'] = 'La competición, paso a paso';
$lang['NoCompetition'] = 'Abra una competición para ver aquí sus etapas.';
$lang['State_todo'] = 'Por hacer';
$lang['State_doing'] = 'En curso';
$lang['State_done'] = 'Hecho';
$lang['CheckDone'] = 'Hecho';
$lang['CheckNoDuel'] = 'Sin encuentros';
$lang['Step_Prepare'] = 'Preparar la competición';
$lang['StepText_Prepare'] = 'Nombre, fechas y lugar, imágenes, turnos con su número de dianas, jueces, programa.';
$lang['Step_Entries'] = 'Inscribir a los arqueros';
$lang['StepText_Entries'] = 'Actualizar primero la lista de licencias y después añadir a los arqueros uno a uno o desde una lista.';
$lang['Step_Targets'] = 'Asignar las dianas';
$lang['StepText_Targets'] = 'Dar a cada arquero un turno y una diana, y después imprimir las listas para exponer.';
$lang['Step_Scorecards'] = 'Preparar la anotación';
$lang['StepText_Scorecards'] = 'Imprimir las hojas de puntuación y, si se usan teléfonos, los códigos que deben leer.';
$lang['Step_Duels'] = 'Preparar los encuentros (opcional)';
$lang['StepText_Duels'] = 'Dar a los encuentros sus dianas y horarios. Si no los hay, marcar la casilla.';
$lang['Step_Qualification'] = 'Clasificación';
$lang['StepText_Qualification'] = 'Introducir las puntuaciones, comprobarlas e imprimir los resultados.';
$lang['Step_Eliminations'] = 'Eliminatorias';
$lang['StepText_Eliminations'] = 'Validar quién pasa, asignar las dianas e introducir las puntuaciones.';
$lang['Step_Robin'] = 'Grupos (round robin)';
$lang['StepText_Robin'] = 'Validar la clasificación, formar los grupos, imprimir las hojas de puntuación e introducir los encuentros.';
$lang['Step_Finals'] = 'Fases finales';
$lang['StepText_Finals'] = 'Validar primero la clasificación y sus desempates: es lo que abre los encuentros. Después, imprimir las hojas de puntuación e introducir los resultados.';
$lang['Step_Publish'] = 'Publicar y guardar';
$lang['StepText_Publish'] = 'Enviar los resultados a ianseo.net y a la federación, y conservar una copia de la competición.';

// Figures of a step
$lang['FactSessions'] = 'Turnos: {$a}';
$lang['FactSessionsEmpty'] = 'Turnos sin dianas: {$a}';
$lang['FactStaff'] = 'Jueces y oficiales: {$a}';
$lang['FactArchers'] = 'Arqueros: {$a}';
$lang['FactPlaced'] = 'Arqueros con diana: {$a}';
$lang['FactDuels'] = 'Pruebas con dianas y horarios: {$a}';
$lang['FactNoFinals'] = 'Ninguna prueba tiene fases finales.';
$lang['FactScored'] = 'Arqueros con puntuación: {$a}';
$lang['FactMatches'] = 'Encuentros decididos: {$a}';
$lang['FactShootOffs'] = 'Clasificaciones por validar: {$a}';
$lang['FactFinals'] = 'Finales decididas: {$a}';

// Entries left out of the menu
$lang['HiddenTitle'] = 'Lo que este nivel quita del menú';
$lang['HiddenText'] = 'Estas páginas siguen funcionando: ábralas desde aquí o cambie de nivel para recuperarlas en el menú.';
