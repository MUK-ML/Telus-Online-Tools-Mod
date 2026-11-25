<?php
define( '_RUN', 1 );
require_once __DIR__ . '/../includes/session.bootstrap.php';
app_bootstrap_session('PostLaunch');
session_start();
require_once '../includes/functions.php';
$vars = http_parse_incoming();
?>
<?php
/**
*
*/
function getMenuWindowsPrefs( $prefs ){	
	return json_decode($prefs,true);
}
$code = "initializeWindows = function(){";
$menuData = getMenu( $_SESSION['group_id'],$_SESSION['user_id'] );
foreach( $menuData['items'] as $id=>$info ){
	if ( $info['href'] != '#' && !empty($info['href']) ){
		$windowsPref = getMenuWindowsPrefs( $info['preferences'] );		
		// Check if we need to update or create a new window
		if( $windowsPref['type']=='modal2' ){
			$code .= "MochaUI.".$info['function_name']." = function(){
				new MochaUI.Window({
// Initialize the fixed panel shell when the DOM is ready.
document.addEventListener('DOMContentLoaded', function(){
	var panelDefinitions = [
		{id: 'files-panel', title: 'Projects', url: 'pages/vendors-view.php', column: 'sideColumn1', height: 400},
		{id: 'panel2', title: 'Search', url: 'pages/search.php', column: 'sideColumn1', height: 100},
		{id: 'panel3', title: 'Filter', url: 'pages/filter.php', column: 'sideColumn1', height: 60},
		{id: 'mainPanel', title: 'Issues', url: 'pages/issues-view.php', column: 'mainColumn', height: null}
	];

	window.MochaUI = window.MochaUI || {};
	window.MochaUI.updateContent = function(options){
		loadPanelContent(options.element, options.url || options.contentURL);
	};

	function runPanelScripts(container){
		Array.prototype.forEach.call(container.querySelectorAll('script'), function(script){
			if (script.src) {
				var external = document.createElement('script');
				external.src = script.src;
				document.head.appendChild(external);
			} else if (script.textContent) {
				window.eval(script.textContent);
			}
			script.remove();
		});
	}

	function loadPanelContent(panel, url){
		if (!panel || !url) return;
		fetch(url, {credentials: 'same-origin'})
			.then(function(response){
				if (!response.ok) throw new Error('Panel request failed: ' + response.status);
				return response.text();
			})
			.then(function(html){
				panel.querySelector('.panel-pad').innerHTML = html;
				runPanelScripts(panel.querySelector('.panel-pad'));
			})
			.catch(function(error){ console.error(error); });
	}

	panelDefinitions.forEach(function(definition){
		var column = document.getElementById(definition.column);
		var panel = document.createElement('section');
		panel.id = definition.id;
		panel.className = 'panel expanded';
		if (definition.height) panel.style.height = definition.height + 'px';
		panel.innerHTML = '<div class="panel-header"><h2>' + definition.title + '</h2></div><div class="panel-pad"></div>';
		column.appendChild(panel);
		loadPanelContent(panel, definition.url);
	});

	var treeScript = document.createElement('script');
	treeScript.src = 'plugins/tree/scripts/tree.js';
	document.head.appendChild(treeScript);
});
	});
	
	// Build windows onDomReady
	//MochaUI.parametricsWindow();	
	// TELUS Notifications
	MochaUI.TELUSNotification = function(message){
		new MochaUI.Window({
			loadMethod: 'html',
			type: 'notification',
			addClass: 'notification',
			content: message,
			closeAfter: '5000',
			width: 350,
			height: 400,
			y: 52,
			padding:  { top: 10, right: 12, bottom: 10, left: 12 },
			shadowBlur: 5,
			bodyBgColor: [255, 255, 255]
		});
	}
}
// Initialize MochaUI when the DOM is ready
window.addEvent('domready', function(){
	MochaUI.Desktop = new MochaUI.Desktop();
	MochaUI.Dock = new MochaUI.Dock({'dockPosition':'top'});
	/* Create Columns	 
	If you are not using panels then these columns are not required.
	If you do use panels, the main column is required. The side columns are optional.
	Create your columns from left to right. Then create your panels from top to bottom,
	left to right. New Panels are inserted at the bottom of their column.
	*/	 
	new MochaUI.Column({
		id: 'sideColumn1',
		placement: 'left',
		width: 200,
		resizeLimit: [100, 300]
	});
	new MochaUI.Column({
		id: 'mainColumn',
		placement: 'main',	
		width: null,
		resizeLimit: [100, 300]
	});
	
	// Add panels to first side column
	new MochaUI.Panel({
		id: 'files-panel',
		title: 'Projects',
		loadMethod: 'xhr',
		contentURL: 'pages/vendors-view.php',
		column: 'sideColumn1',
		height: 450,
		onContentLoaded: function(){
			//if ( !MochaUI.treeScript == true ){
				new Request({
					url: 'plugins/tree/scripts/tree.js',
					method: 'get',
					onSuccess: function() {						
						buildTree('tree1');
						MochaUI.treeScript = true;
					}.bind(this)
				}).send();
			//}
		}
	});	
	// Add panels to first side column
	new MochaUI.Panel({
		id: 'panel2',
		title: 'Search',
		loadMethod: 'xhr',
		contentURL: 'pages/search.php',
		column: 'sideColumn1',
		height: 100
	});	
	
	// Add panels to first side column
	new MochaUI.Panel({
		id: 'panel3',
		title: 'Filter',
		loadMethod: 'xhr',
		contentURL: 'pages/filter.php',
		column: 'sideColumn1',
		height: 60
	});	
	
	
	
	
	
	// Add panels to main column	
	new MochaUI.Panel({
		id: 'mainPanel',
		title: 'Issues',
		loadMethod: 'xhr',
		contentURL: 'pages/issues-view.php',
		column: 'mainColumn',
		panelBackground: '#fff'
	});
	MochaUI.Modal = new MochaUI.Modal();	
	MochaUI.Desktop.desktop.setStyles({
		'background': '#fff',
		'visibility': 'visible'
	});
	initializeWindows();
});
// This runs when a person leaves your page.
window.addEvent('unload', function(){
	if (MochaUI) MochaUI.garbageCleanUp();
});";

$filename = "mocha-init.js";
// Send HTTP headers
header("Cache-Control: must-revalidate");
header("Content-Type: text/javascript");
header('Content-Length: '.strlen($code));
header("Content-Disposition: inline; filename=$filename");

// Output merged code
echo $code;