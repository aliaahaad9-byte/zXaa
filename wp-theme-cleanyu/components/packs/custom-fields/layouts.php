<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
$layouts['slider'/* ID HERE */] = array(
	'name'   => 'سليدر',
	'nameEN' => 'Slider',
	'name'   => 'جريد',
	'type'   => 'layout', // layout - name
	'layout' => '<div class="SliderIcon">
		<span></span>
		<i class="fa fa-angle-right"></i>
		<i class="fa fa-angle-left"></i>
		<div class="DotsIcon">
			<em class="active"></em>
			<em></em>
			<em></em>
		</div>
	</div>'
);
$layouts['good'/* ID HERE */] = array(
	'name'   => 'المميزات',
	'nameEN' => 'Good',
	'type'   => 'name', // layout - name
	'layout' => '<div class="GoodIcon"><li><em></em><span></span></li><li><em></em><span></span></li><li><em></em><span></span></li><li><em></em><span></span></li></div>'
);
$layouts['bad'/* ID HERE */] = array(
	'name'   => 'العيوب',
	'nameEN' => 'Bad',
	'type'   => 'name', // layout - name
	'layout' => '<div class="BadIcon"><li><em></em><span></span></li><li><em></em><span></span></li><li><em></em><span></span></li><li><em></em><span></span></li></div>'
);
$layouts['4columns'/* ID HERE */] = array(
	'name'   => '4 صفوف',
	'nameEN' => '4 Columns',
	'type'   => 'layout', // layout - name
	'layout' => '<div class="Columns4Icon"><em></em><em></em><em></em><em></em><em></em><em></em><em></em><em></em></div>'
);
$layouts['4columns_2'/* ID HERE */] = array(
	'name'   => '4 صفوف صف واحد',
	'nameEN' => '4 Columns 1 row',
	'type'   => 'layout', // layout - name
	'layout' => '<div class="Columns4Icon Larger"><em></em><em></em><em></em><em></em><em></em><em></em><em></em><em></em></div>'
);
$layouts['3columns'/* ID HERE */] = array(
	'name'   => '2 صفوف',
	'nameEN' => '2 Columns',
	'type'   => 'layout', // layout - name
	'layout' => '<div class="Columns3Icon"><em></em><em></em><em></em><em></em><em></em><em></em></div>'
);
$layouts['contentarea'/* ID HERE */] = array(
	'name'   => 'مساحة محتوى',
	'nameEN' => 'Content Area',
	'type'   => 'layout', // layout - name
	'layout' => '<div class="ContentareaIcon"><span></span><em></em></div>'
);
$layouts['adsarea'/* ID HERE */] = array(
	'name'   => 'منطقة اعلانية',
	'nameEN' => 'Alert',
	'type'   => 'layout', // layout - name
	'layout' => '<div class="AdsIcon"><span>ADS</span></div>'
);
$layouts['alert'/* ID HERE */] = array(
	'name'   => 'تنبيهات',
	'nameEN' => 'Ads Area',
	'type'   => 'layout', // layout - name
	'layout' => '<div class="AlertIcon"><span>Alert!!</span></div>'
);
$layouts['singleblock'/* ID HERE */] = array(
	'name'   => 'بلوك منفرد',
	'nameEN' => 'Single Block',
	'type'   => 'layout', // layout - name
	'layout' => '<div class="SingleBlockIcon"><em></em><span></span></div>'
);
$layouts['buttons'/* ID HERE */] = array(
	'name'   => 'أزرار',
	'nameEN' => 'Buttons',
	'type'   => 'layout', // layout - name
	'layout' => '<div class="ButtonIcon"><em>Button</em></div>'
);
