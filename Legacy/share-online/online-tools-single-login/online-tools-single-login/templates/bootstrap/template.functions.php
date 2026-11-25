<?php
/**

*/
function bootstrap_html_pagination( $_pagination )
{
	#debug_screen($_pagination,false);
	if( (int)$_pagination['full_array']['actual_page'] > 1 )
	{
		$_navigation .= '<li class="page-item"><a class="page-link" href="' . $_pagination['full_array']['previous']['link'] . '">&laquo;</a></li>';
	}else{
		//$_navigation .= '<li class="page-item"><a class="page-link" href="' . $_pagination['full_array']['previous']['link'] . '">&laquo;</a></li>';
	}
	#
	foreach( $_pagination['full_array']['all_links'] as $_k => $_v )
	{
		$_selected = ( (int)$_pagination['full_array']['actual_page'] === (int)$_v['page'] ) ? 'active' : '';
		$_navigation .= '<li class="page-item ' . $_selected . '"><a class="page-link" href="' . $_v['link'] . '">' . $_v['page'] . '</a></li>';
	}
	#
	if( (int)$_pagination['full_array']['actual_page'] === (int)$_pagination['total_num_page']  )
	{
		//$_navigation .= '<li class="page-item"><a class="page-link" href="' . $_pagination['full_array']['next']['link'] . '">&raquo;</a></li>';
	}else{
		if( (int)$_pagination['total_num_page'] > 1 )
			$_navigation .= '<li class="page-item"><a class="page-link" href="' . $_pagination['full_array']['next']['link'] . '">&raquo;</a></li>';
	}
	#
	if ( empty($_navigation) )
	{
		$_navigation = '<li class="page-item"><a class="page-link" href="#">No more pages</a></li>';
	}
	#
	echo '			
				<ul class="pagination pagination-sm mb-0 float-end">
						'. $_navigation .'
				</ul>';
}

?>