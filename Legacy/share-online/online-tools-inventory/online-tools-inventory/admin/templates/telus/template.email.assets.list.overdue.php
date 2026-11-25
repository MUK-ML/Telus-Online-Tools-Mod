<?php
global $return_list;
?>
<div id="" style="">
	<table width="70%" border="1" style="border-collapse:collapse;" cellpadding="0" cellspacing="0">
		<tr>
			<td width="20%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Asset #');?></b></td>
			<td width="10%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Vendor');?></b></td>
			<td width="15%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Model #');?></b></td>
			<td width="10%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Carrier');?></b></td>
			<td width="10%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Release');?></b></td>
			<td width="" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Return/Extend Return Date');?></b></td>
			<td width="" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Business Case for Extension');?></b></td>
			
		</tr>
		<?php 
		if( count($return_list)>0 ){
			$_x=0;
			foreach( $return_list as $_id => $_item ){ 
		?>
		<tr>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['asset_number'];?></td>			
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['vendor_name'];?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['modelname'];?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['carrier_name'];?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['release_name'];?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"></td>
		</tr>		
		<?php
			}
		}else{
		?>
		<tr>
			<td colspan="6" width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo string_get_word('No assets');?></td>
		</tr>				
		<?php }?>
	</table>
	<div class="clear"></div>
</div>