<?php

//require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Aws\S3\S3Client;
use CodeIgniter\I18n\Time;
use Config\MasterMenu;

if(! function_exists('send_mail'))
{
	function send_mail($mail_to, $cc_list=NULL, $bcc_list=NULL, $message=NULL, $subject=NULL, $from=NULL, $attachment=NULL)
	{
		$usernameSmtp = 'AKIAUATJGQGT4RHJOZTG';
		$passwordSmtp = 'BG2pLAD1PO4uJrmRUkkdJFe195sDKheI+HYuS2gaYZoE';
		$host = 'email-smtp.ap-southeast-1.amazonaws.com';
		$port = 587;
		$mail = new PHPMailer(true);
		
		$sender = 'info@startsolar.co.uk';
		$senderName = 'start solar';
			
		$mail->isSMTP();
		
		if( ENVIRONMENT == "production"){
			
			if($from != NULL && $from != ""){
		    
				if( substr($from, strpos($from, '@') + 1) == "startsolar.co.uk" || substr($from, strpos($from, '@') + 1) == "startsolar.ie"){
					$mail->setFrom($from, $senderName);
					$mail->addReplyTo($from, $senderName);
				}else{
					$mail->setFrom($sender, $senderName);
					$mail->addReplyTo($sender, $senderName);
				}
				
			}else{
				
				$mail->setFrom($sender, $senderName);
				$mail->addReplyTo($sender, $senderName);
			}
			
		}else{
			
			$mail->setFrom($sender, $senderName);
			$mail->addReplyTo($sender, $senderName);
			
		}
		
		
		
		$mail->Username   = $usernameSmtp;
		$mail->Password   = $passwordSmtp;
		$mail->Host       = $host;
		$mail->Port       = $port;
		$mail->SMTPAuth   = true;
		$mail->SMTPSecure = 'tls';
		$mail->SMTPDebug  = 0;
		$mail->AddCustomHeader('X-SES-CONFIGURATION-SET','SNNConfigurationForSES');
		
		if( ENVIRONMENT == "production"){
		
			if(is_array($mail_to)){
				
				foreach( $mail_to as $to){
					$mail->addAddress($to);
				}
				
			}else{
				if( $mail_to != ""){
    			
					foreach( explode(",",$mail_to) as $to){
						$mail->addAddress($to);
					}
				}
			}
			
			if(is_array($cc_list)){
				
				foreach( $cc_list as $cc){
					$mail->addCC($cc);
				}
				
			}else{
				if($cc_list != '' && $cc_list != NULL){
    			
					foreach( explode(",",$cc_list) as $cc){
						$mail->addCC($cc);
					}
				}
			}
			
			if(is_array($bcc_list)){
				
				foreach( $bcc_list as $bcc){
					$mail->addBCC($bcc);
				}
				
			}else{
				if($bcc_list != '' && $bcc_list != NULL){
    			
					foreach( explode(",",$bcc_list) as $bcc){
						$mail->addBCC($bcc);
					}
				}
			}
    		
		
		}else{
		    $mail->addAddress('er.abhikum@gmail.com');
			
		}
			
		$mail->isHTML(true);
		$mail->Subject    = $subject;
		$mail->Body       = $message;
		
		$contextOptions = [
			"ssl" => [
				"verify_peer" => false,
				"verify_peer_name" => false,
			]
		];
		
		if($attachment != NULL){
			
			if(is_array($attachment)){
				foreach($attachment as $attach){
					if ( preg_match('#^http(s)?://#', $attach)) {
						
						$mail->addStringAttachment(file_get_contents($attach, false, stream_context_create($contextOptions)), pathinfo($attach,PATHINFO_BASENAME));
						
					}else{
						
						if (file_exists($attach)) {
							$mail->addAttachment($attach);
						}
					}
				}
			}else{
				if ( preg_match('#^http(s)?://#', $attachment)) {
					$mail->addStringAttachment(file_get_contents($attachment, false, stream_context_create($contextOptions)), pathinfo($attachment,PATHINFO_BASENAME));
					
				}else{
					if (file_exists($attachment)) {
						$mail->addAttachment($attachment);
					}
				}	
			}
		}
		
		try {
			$mail->send();
			$result = array('error' => 'No', 'msg' => 'Mail sent successfully');
		} catch (Exception $e) {
			$result = array('error' => 'Yes', 'msg' => 'Error : '.$e->getMessage());
		}
		return $result;
	}
}

if (! function_exists('menu_active')) {

    /**
     * Check if current URI matches given route(s)
     *
     * @param string|array $routes
     * @param string $class
     * @return string
     */
    function menu_active($routes, string $class = 'active'): string
    {
        $uri = service('uri')->getSegment(1);

        foreach ((array) $routes as $route) {
            // exact match
            if ($uri === trim($route, '/')) {
                return $class;
            }
			
            // wildcard match (dashboard/*)
            if (str_starts_with($route, '*')) {
                $route = trim($route, '*');
                if (str_starts_with($uri, trim($route, '/'))) {
                    return $class;
                }
            }
        }

        return '';
    }
}

if (! function_exists('masterMenuCards')) {
	
    function masterMenuCards(): array
    {
        $user = auth()->user();
        $cfg  = config(MasterMenu::class);
	
        $out = [];

        foreach ($cfg->cards as $card) {
            $allowedItems = [];

            foreach ($card['items'] as $item) {
                $perm = $item['perm'] ?? null;

                // if no perm set => visible to all logged-in users
                $canSee = $perm ? $user->can($perm) : true;

                if ($canSee) {
                    // build final URL
                    if (!empty($item['external'])) {
                        $item['final_url'] = rtrim($cfg->externalBaseUrl, '/') . '/' . ltrim($item['url'], '/');
                    } else {
                        $item['final_url'] = base_url($item['url']);
                    }
                    $allowedItems[] = $item;
                }
            }

            // show card only if it has at least one allowed link
            if (!empty($allowedItems)) {
                $card['items'] = $allowedItems;
                $out[] = $card;
            }
        }

        return $out;
    }
}

if (! function_exists('sidebarMenuItems')) {

    /**
     * Return sidebar menu items filtered by the current user's permissions
     * and sorted by the global sort order stored in settings.
     *
     * Results are cached in session to avoid DB queries (setting + permission
     * checks) on every page load. Cache refreshes every 30 minutes or on logout.
     */
    function sidebarMenuItems(): array
    {
        $session   = session();
        $activeApp = \App\Services\AppSwitcherService::current();
        $userGroups = auth()->user()->getGroups();
        $primaryGroup = ! empty($userGroups) ? array_key_first($userGroups) : 'default';
        $appConfig = $session->get('appConfig');
        $pylonEnabled = (($appConfig->pylon_integrated ?? 'No') === 'Yes') ? 'Yes' : 'No';
        $cacheKey  = 'sidebarMenu_' . $activeApp . '_' . $primaryGroup . '_' . $pylonEnabled;
        $expiryKey = $cacheKey . '_expiry';

        // Return cached menu if still valid
        $cached = $session->get($cacheKey);
        $expiry = $session->get($expiryKey);
        if ($cached !== null && $expiry !== null && time() < $expiry) {
            return $cached;
        }

        // Build menu from scratch
        $user = auth()->user();

        // Load menu config based on active application context
        if ($activeApp === 'heatpump') {
            $cfg = config(\Config\HpSidebarMenu::class);
        } else {
            $cfg = config(\Config\SidebarMenu::class);
        }
        $cfgItems  = $cfg->items;

        // Apply stored sort order (per group, falling back to global)
        $baseSortKey = ($activeApp === 'heatpump') ? 'HpSidebarMenu.sortOrder' : 'SidebarMenu.sortOrder';
        $order = setting($baseSortKey . '.' . $primaryGroup);
        if (! is_array($order) || empty($order)) {
            $order = setting($baseSortKey);
        }
        if (is_array($order) && ! empty($order)) {
            $lookup = [];
            foreach ($cfgItems as $item) {
                $key = $item['perm'] ?? $item['label'];
                $lookup[$key] = $item;
            }
            $sorted = [];
            foreach ($order as $key) {
                if (isset($lookup[$key])) {
                    $sorted[] = $lookup[$key];
                    unset($lookup[$key]);
                }
            }
            foreach ($lookup as $item) {
                $sorted[] = $item;
            }
            $cfgItems = $sorted;
        }

        $items = [];

        foreach ($cfgItems as $item) {
            $perm = $item['perm'] ?? null;

            if (($item['active'] ?? null) === 'pylon' && $pylonEnabled !== 'Yes') {
                continue;
            }

            // Check group restriction (if set, user must be in one of the listed groups)
            if (!empty($item['group'])) {
                $groups = (array) $item['group'];
                if (!$user->inGroup(...$groups)) {
                    continue;
                }
            }

            // Check parent permission
            if ($perm && ! $user->can($perm)) {
                continue;
            }

            // Filter children
            if (! empty($item['children'])) {
                $allowedChildren = [];
                foreach ($item['children'] as $child) {
                    $childPerm = $child['perm'] ?? null;
                    if ($childPerm && ! $user->can($childPerm)) {
                        continue;
                    }
                    $child['final_url'] = base_url($child['url']);
                    $allowedChildren[] = $child;
                }

                // Skip parent if no visible children
                if (empty($allowedChildren)) {
                    continue;
                }
                $item['children'] = $allowedChildren;
            }

            $item['final_url'] = ($item['url'] === '#') ? '#' : base_url($item['url']);
            $items[] = $item;
        }

        // Cache in session for 30 minutes
        $session->set($cacheKey, $items);
        $session->set($expiryKey, time() + 1800);

        return $items;
    }
}

if(! function_exists('user_alias_name'))
{
	function user_alias_name( $user_id ){
		
		if( $user_id > 0 ){
		    $users 	= auth()->getProvider();
    		$arInfo = $users->findById($user_id);
    		
    		if(!empty($arInfo)){
    			return $arInfo->alias_name;
    		}else{
    			return "";
    		}    
		}else{
		    return "";
		}
	}
}

if(! function_exists('delete_directory'))
{
	function delete_directory($dirname) {
		
		if(is_dir($dirname)){
			if (is_dir($dirname)){
			$dir_handle = opendir($dirname);
			}
			if (!$dir_handle){
				return false;
			}

			while($file = readdir($dir_handle)) {
				if ($file != "." && $file != "..") {
					if (!is_dir($dirname."/".$file))
						unlink($dirname."/".$file);
					else
						delete_directory($dirname.'/'.$file);
				}
			}
			closedir($dir_handle);
			rmdir($dirname);
			return true;
		}
	}
}

if (!function_exists('mysql_date'))
{
	function mysql_date($date)
	{
		if($date != ''){
			$date = date('Y-m-d', strtotime($date));
		}else{
			$date = ''; 
		}
		return $date;
	}	
}

if (!function_exists('mysql_time'))
{
	function mysql_time($time)
	{
		
		if($time != ''){
			$time = date('H:i A', strtotime($time));
		}else{
			$time = ''; 
		}
		return $time;
	}	
}

if (!function_exists('date_display'))
{
	function date_display($date)
	{
		if($date != '' && $date != '0000-00-00'){
			$date = date('d-M-Y', strtotime($date));
		}else{
			$date = ''; 
		}
		return $date;
	}	
}

if (!function_exists('datetime_display'))
{
	function datetime_display($date)
	{
		if($date != '' && $date != '0000-00-00' && $date != '0000-00-00 00:00:00'){

			if(substr($date, -8) == "00:00:00"){
				$date = date('d-M-Y', strtotime($date));
			}else{
				$date = date('d-M-Y h:i A', strtotime($date));
			}
			
		}else{
			$date = ''; 
		}
		return $date;
	}	
}

if (!function_exists('time_display'))
{
	function time_display($time)
	{
		if($time != '' && $time != null && $time != "00:00:00"){
			$time = date('h:i A', strtotime($time));
		}else{
			$time = ''; 
		}
		return $time;
	}	
}

if (!function_exists('phone_number_format'))
{
	function phone_number_format($number) {
	
		$number = preg_replace("/[^\d]/","",$number);
		// get number length.
		$length = strlen($number);
		// if number = 10
		if($length == 10) {
			$number = preg_replace("/^1?(\d{4})(\d{3})(\d{3})$/", "$1 $2 $3", $number);
		}
		return $number;
	}
}

if(! function_exists('cleanURL'))
{
	function cleanURL($string){
		
		// Replaces all spaces with hyphens.
		$string = str_replace(' ', '_', $string);

		// Removes special chars.
		$string = preg_replace('/[^A-Za-z0-9\-]/', '', $string);
		// Replaces multiple hyphens with single one.
		$string = preg_replace('/_+/', '-', $string);
		
		return $string;
	}
}

if(! function_exists('file_size'))
{
	function file_size($file){
		
		$fileSizeMB = 0;
		if( file_exists( $file )){
			
			$fileSizeBytes = filesize($file);

			//Convert the bytes into MB.
			$fileSizeMB = ($fileSizeBytes / 1024 / 1024);

			//Format it so that only 2 decimal points are displayed.
			$fileSizeMB = number_format($fileSizeMB, 2);
		}
		return $fileSizeMB;
		
	}
}

if(! function_exists('filesize_kb'))
{
	function filesize_kb( $file_path, $file_name){
		
		//Relative path to our file.
		$file = $file_path.'/'.$file_name;
		
		$fileSizeKB = 0;
		if( file_exists( $file )){
			//Get the file size in bytes
			$fileSizeBytes = filesize($file);
			//Convert the bytes into KB.
			$fileSizeKB = round($fileSizeBytes / 1024);
		}
		return $fileSizeKB;
	}
}

if(! function_exists('merge_contact_no'))
{
	function merge_contact_no( $phone_no, $mobile_no, $seprator=", " ){
		
		$contact_no = [];
		if($phone_no != "" && $phone_no != "0"){
			$contact_no[] = phone_number_format($phone_no);
		}
		if($mobile_no != "" && $mobile_no != "0"){
			$contact_no[] = phone_number_format($mobile_no);
		}
		return ( !empty($contact_no) ? implode($seprator,$contact_no) : "");
	}
}

if(! function_exists('no_stc'))
{
	function no_stc($postcode, $ttl_system_size, $date=null){
	
		if( $date == ""){
			$date = au_now();
		}
	
		$no_stc = 0;
		if($postcode != "" && $ttl_system_size != "" && $date != ""){
			
			$db 		= db_connect();
			$sql 		= 'select * from tbl_pc_rating' ;
			$query 		= $db->query($sql);
			$pc_data 	= $query->getResultArray();
			
			$rating = 0;
			foreach($pc_data as $pc){
				
				if(($pc['postcode_from'] >= $postcode) && ($postcode <= $pc['postcode_to'])){
					$rating = $pc['rating'];
				}
			}
			$deeming_period = ('2030' - date('Y', strtotime($date))) + 1;
			$no_stc = floor($ttl_system_size * $rating * $deeming_period);
		}
		
		return $no_stc;
	}
}

if(! function_exists('current_week_dates'))
{
	function current_week_dates( $current_date_limit='Yes'){
		
		$current_dayname = ($current_date_limit == 'Yes' ? date("l") : "sunday");
		$array = array();
		
		$start 		= date("Y-m-d",strtotime('monday this week'));
		$end 		= date("Y-m-d",strtotime("$current_dayname this week"));
		$interval 	= new DateInterval('P1D');
	  
		$realEnd = new DateTime($end);
		$realEnd->add($interval);
	  
		$period = new DatePeriod(new DateTime($start), $interval, $realEnd);
	  
		foreach($period as $date) {                 
			$array[] = $date->format('Y-m-d'); 
		}
	 
		return $array;	
	}
}

if(! function_exists('last_week_dates'))
{
	function last_week_dates(){
		
		$lastWeek = array();
 
		$prevMon = abs(strtotime("previous monday"));
		$currentDate = abs(strtotime("today"));
		$seconds = 86400; //86400 seconds in a day
	 
		$dayDiff = ceil( ($currentDate-$prevMon)/$seconds ); 
	 
		if( $dayDiff < 7 )
		{
			$dayDiff += 1; //if it's monday the difference will be 0, thus add 1 to it
			$prevMon = strtotime( "previous monday", strtotime("-$dayDiff day") );
		}
	 
		$prevMon = date("Y-m-d",$prevMon);
	 
		// create the dates from Monday to Sunday
		for($i=0; $i<7; $i++)
		{
			$d = date("Y-m-d", strtotime( $prevMon." + $i day") );
			$lastWeek[]=$d;
		}
	 
		return $lastWeek;
	}
}

if(! function_exists('last_nNumber_dates'))
{
	function last_nNumber_dates( $number=7 ){
		
		$date = date('Y-m-d');
		$dates = array();
		for($i=1; $i <= $number; $i++){
		$date = date('Y-m-d', strtotime('-1 day', strtotime($date)));
			$dates[] = date('Y-m-d', strtotime($date));
		}
		return $dates;
	}
}

if(! function_exists('last_nWorking_dates'))
{
	function last_nWorking_dates( $days=7){
		
		$i = 0;
		$work_day = date('Y-m-d', now());
		$weekoff = ['Sunday'];
		$dates = [];
		while($i != $days)
		{
			$work_day = date('Y-m-d', strtotime('-1 day', strtotime($work_day)));
			$day_name = date('l', strtotime($work_day));

			if( !in_array($day_name, $weekoff))
			{
				$dates[] = $work_day;
				$i++;
			}
		}
		return $dates;
	}
}

if(! function_exists('upload_file_aws_s3'))
{
	function upload_file_aws_s3( $data ){
		
		$buckets 		= config('SiteConfig')->s3_bucket;
		$bucket_info 	= $buckets[session('selected_region')][getenv('CI_ENVIRONMENT')];
		
		// Instantiate an Amazon S3 client.
		$s3Client = new S3Client([
			'version' => $bucket_info['version'],
			'region'  => $bucket_info['region'],
			'credentials' => [
				'key'    => $bucket_info['key'],
				'secret' => $bucket_info['secret']
			]
		]);
		
		$bucket = $bucket_info['bucket'];
		
		$fData = pathinfo($data['file']);
		$key  = $fData['filename']."_".time().".".$fData['extension'];
		
		$response = array();
		
		try {
			
			$result = $s3Client->putObject([
				'Bucket' => $bucket,
				'Key'    => $data['upload_folder']."/".$key,
				'Body'   => fopen($data['file'], 'r'),
				'ACL'    => 'public-read', // make file 'public'
			]);
			
			$response =	[
				'error' => 'No', 
				'file_url' => $result->get('ObjectURL'), 
				'message' => 'File uploaded successfully.'
			];
		
		} catch (Aws\S3\Exception\S3Exception $e) {
		
			$response = [
				'error' 	=> 'Yes', 
				'file_url'	=> "",
				'message' 	=> $e->getMessage()
			];
		}
		
		return $response;
		
	}
}

if(! function_exists('user_group_id'))
{
	function user_group_id( $user_group ){
		
		$db = db_connect();
		
		$sql 	= 'select id from groups where LOWER(REPLACE(name, " ", "_")) ="'.$user_group.'"' ;
		$query 	= $db->query($sql);
		$arInfo = $query->getRowArray();
		
		if(!empty($arInfo)){
			return $arInfo['id'];
		}else{
			return "";
		}
	}
}

if(! function_exists('amount_with_currency'))
{
	function amount_with_currency( $amount, $decimal=2 ){
		
		if( $amount != "" ){
			return "$ ".number_format($amount,$decimal);
		}else{
			return "";
		}
	}
}

if(! function_exists('product_with_unit'))
{
	function product_with_unit( $product, $value ){
		
		if( in_array($product,[1,2]) && $value != "" ){
			return $value." kW";
		}else if( in_array($product,[3]) && $value != ""){
			return $value." kWh";
		}else{
			return $value;
		}
	}
}

if(! function_exists('days_in_month'))
{
	function days_in_month($month, $year)
	{
		if ($month == "02")
		{
			if ($year % 4 == 0) return 29;
			else return 28;
		}
		else if ($month == "01" || $month == "03" || $month == "05" || $month == "07" || $month == "08" || $month == "10" || $month == "12") return 31;
		else return 30;
	}
}

if(! function_exists('array_by_key'))
{
	function array_by_key($array, $key='id') {
		
		$new_array = array();
		if(!empty($array)) {
			foreach($array as $row){
				$new_array[$row[$key]][] = $row;
			}
		}
		return $new_array;
	}
}

if(! function_exists('array_key_id'))
{
	function array_key_id($array, $key='id') {
		
		$new_array = array();
		if(!empty($array)) {
			foreach($array as $row){
				$new_array[$row[$key]] = $row;
			}
		}
		return $new_array;
	}
}

if(! function_exists('percentage_value'))
{
	function percentage_value($count, $total, $round=0) {
		$percentage = 0;
		if($total > 0 ){
			$count1 = $count / $total;
			$count2 = $count1 * 100;
			$percentage = number_format($count2, $round);
		}		
		return $percentage;
	}
}

if(! function_exists('address_latitude_longitude'))
{
	function address_latitude_longitude($address) {
		
		// Google Maps API Key 
		$GOOGLE_API_KEY = 'AIzaSyAOMM7J8xK5nRhttX3ApgEgsA5YjtJb5NY';
		
		// Formatted address 
		$formatted_address = str_replace(' ', '+', $address); 
		 
		// Get geo data from Google Maps API by address 
		$geocodeFromAddr = file_get_contents("https://maps.googleapis.com/maps/api/geocode/json?address={$formatted_address}&key={$GOOGLE_API_KEY}"); 
		 
	    // Decode JSON data returned by API 
		$apiResponse = json_decode($geocodeFromAddr); 
		
		if( $apiResponse->status == "OK"){
		
			// Retrieve latitude and longitude from API data 
			$latitude  = $apiResponse->results[0]->geometry->location->lat;  
			$longitude = $apiResponse->results[0]->geometry->location->lng;
			
			return [
				'error'		=> "No",
				'latitude'	=> $latitude,
				'longitude'	=> $longitude
			];
			
		}else{
			
			return [
				'error'		=> "Yes",
				'latitude'	=> "",
				'longitude'	=> ""
			];
		}
		
		
	}
}

if(! function_exists('clean_data'))
{
	function clean_data($data) {
		
		if($data == "" ){
			return "";
		}
		
		$data = trim($data);
		$data = stripcslashes($data);
		$data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
		return $data;
	}
}

if(! function_exists('clean_before_db'))
{
	function clean_before_db($data) {
		$cleaned_data = [];
		if(!empty($data)){
			foreach( $data as $key => $field ){
				$cleaned_data[$key] = clean_data($field);
			}
		}
		return $cleaned_data;
	}
}


if(! function_exists('mb_unserialize'))
{
	function mb_unserialize($string) {
		$string = preg_replace_callback(
			'!s:(\d+):"(.*?)";!s',
			function ($matches) {
				if ( isset( $matches[2] ) )
					return 's:'.strlen($matches[2]).':"'.$matches[2].'";';
			},
			$string
		);
		return unserialize($string);
	}
}

if(! function_exists('time_in_hours_minutes'))
{
	function time_in_hours_minutes($time1, $time2) {
		
		if( $time1 == "" || $time2 == ""){
			return "";
		}
		
		$datetime1 = new DateTime($time1);
		$datetime2 = new DateTime($time2);
		
		$interval = $datetime1->diff($datetime2);

		$hours = $interval->h;
		$minutes = $interval->i;
		$hours += $interval->d * 24;
		
		return $hours.":".$minutes;
	}
}

if(! function_exists('base64_to_image'))
{
	function base64_to_image( $base64_code, $path, $image_name = null ) {
		
		try {
			$filename = "";
			$store_at = "";
			if ( !empty($base64_code) && !empty($path) ){
	 
				// split the string to get extension and remove not required part
				// $string_pieces[0] = to get image extension
				// $string_pieces[1] = actual string to convert into image
				$string_pieces = explode( ";base64,", $base64_code);
		 
				/*@ Get type of image ex. png, jpg, etc. */
				// $image_type[1] will return type
				$image_type_pieces = explode( "image/", $string_pieces[0] );
		 
				$image_type = $image_type_pieces[1];
		 
				/*@ Create full path with image name and extension */
				$store_at = $path.md5(uniqid()).'.'.$image_type;
		 
				/*@ If image name available then use that  */
				if ( !empty($image_name) ) :
					$filename = $image_name.'.'.$image_type;
					$store_at = $path.'/'.$filename;
				endif;
		 
				$decoded_string = base64_decode( $string_pieces[1] );
				
				file_put_contents( $store_at, $decoded_string );
			}
			
			return [
				'error' 	=> "No",
				'message'	=> "Converted to image",
				'store_at'	=> $store_at,
				'filename'	=> $filename
			];
			
			
		}catch (exception $e) {
			return [
				'error' 	=> "Yes",
				'message'	=> $e->getMessage()
			];
		}
	}
}


if(! function_exists('mergeTextWithImage'))
{
	function mergeTextWithImage( $baseImagePath, $outputPath, $text )
    {
        // Load the base image
        $baseImage = imagecreatefromjpeg($baseImagePath);

        // Create a text-based image
        $textImageWidth = 450;
        $textImageHeight = 100;
        $textImage = imagecreatetruecolor($textImageWidth, $textImageHeight);

        // Allocate colors
        $backgroundColor = imagecolorallocate($textImage, 0, 0, 0); // Black
        $textColor = imagecolorallocate($textImage, 255, 255, 255); // White

        // Fill the background color
        imagefilledrectangle($textImage, 0, 0, $textImageWidth, $textImageHeight, $backgroundColor);
		
        // Define text and font properties
        $fontPath = WRITEPATH . 'fonts/FreeSerif.ttf'; // Path to your TTF font file
        $fontSize = 14;

        // Add text to the text-based image
        $textX = 10; // X-coordinate for the text
        $textY = 50; // Y-coordinate for the text
		$wrappedText = wordwrap($text, 50, "\n");
        imagettftext($textImage, $fontSize, 0, $textX, $textY, $textColor, $fontPath, $wrappedText);

        // Merge the text image with the base image
        $mergeX = 40; // X-coordinate for merging
        $mergeY = 40; // Y-coordinate for merging
        imagecopymerge($baseImage, $textImage, $mergeX, $mergeY, 0, 0, $textImageWidth, $textImageHeight, 40); // 40% opacity

        // Save the resulting image
        imagejpeg($baseImage, $outputPath, 100);

        // Destroy the resources
        imagedestroy($baseImage);
        imagedestroy($textImage);

        // Return the file path for verification
        return $outputPath;
    }
}

if(! function_exists('timeAgo'))
{
	function timeAgo($date) {
		
		$time = Time::parse($date, session('selected_region_info')['time_zone']);
		return $time->humanize();
	}
}

if(! function_exists('timeOfDay'))
{
	function timeOfDay() {
		
		$hour = date('H'); // Get current hour in 24-hour format

		if ($hour >= 5 && $hour < 12) {
			return "Morning";
		} elseif ($hour >= 12 && $hour < 17) {
			return "Afternoon";
		} elseif ($hour >= 17 && $hour < 21) {
			return "Evening";
		} else {
			return "Night";
		}
	}
}

if(! function_exists('is_within_time_window'))
{
	function is_within_time_window(string $start, int $days = 1): bool
    {
		$config = config('App');
		$timezone = new \DateTimeZone($config->appTimezone);
		
		if (strlen($start) === 10) $start .= ' 00:00:00';
		$startTime = new \DateTime($start, $timezone);
		
		// Clone and add days to start time
        $endTime = clone $startTime;
        $endTime->modify('+' . ($days - 1) . ' days')->setTime(23, 59, 59);
		
        $now 		= new \DateTime('now', $timezone);
		
        return $now >= $startTime && $now <= $endTime;
    }
}

if(! function_exists('getDaysHoursDiff'))
{
	function getDaysHoursDiff($startDateTime, $endDateTime)
	{
		// Create DateTime objects
		$start = new DateTime($startDateTime);
		$end   = new DateTime($endDateTime);

		// Get the difference
		$diff = $start->diff($end);

		// Total days and remaining hours
		$days = $diff->days;
		$hours = $diff->h + ($diff->days * 24); // total hours if needed
		$remainingHours = $diff->h;
		$minutes = $diff->i;

		// Return formatted result
		return [
			'days' => $days,
			'hours' => $remainingHours,
			'total_hours' => $hours,
			'minutes' => $minutes,
			'formatted' => sprintf('%d days - %d hours', $days, $remainingHours, $minutes)
		];
	}
}

if (! function_exists('humanizeFilename'))
{
    function humanizeFilename(string $filename, int $limit = 0): string
    {
        // 1. Decode URL encoding
        $decoded = urldecode($filename);

        // 2. Separate name and extension
        $extension = pathinfo($decoded, PATHINFO_EXTENSION);
        $name      = pathinfo($decoded, PATHINFO_FILENAME);

        // 3. Remove trailing timestamps (_1757407136 etc.)
        $name = preg_replace('/(?:[_-]\d{10,})+$/', '', $name);

        // 4. Replace "_" and "-" with space
        $name = str_replace(['_', '-'], ' ', $name);

        // 5. Insert space before CamelCase letters
        $name = preg_replace('/(?<!\s)(?<!^)([A-Z])/', ' $1', $name);

        // 6. Optional: split "invoice"
        $name = preg_replace('/invoice/i', ' Invoice', $name);

        // 7. Normalize spaces
        $name = preg_replace('/\s+/', ' ', $name);
        $name = trim($name);

        // 8. Title case
        $name = ucwords(strtolower($name));

        // --------------------------
        // 9. Apply character limit
        // --------------------------
        if ($limit > 0) {

            // Keep extension properly
            $extWithDot = $extension ? '.' . $extension : '';
            $extLen = strlen($extWithDot);

            // Allow room for "..."
            $ellipsis = '...';
            $ellipsisLen = strlen($ellipsis);

            // Only truncate name part
            if (strlen($name) + $extLen > $limit) {

                $available = $limit - $extLen - $ellipsisLen;

                if ($available > 0) {
                    $name = substr($name, 0, $available) . $ellipsis;
                } else {
                    // Not enough room even for truncated name → fallback
                    $name = substr($name, 0, max(0, $limit - $extLen));
                }
            }
        }

        // 10. Re-attach extension
        return $name . ($extension ? '.' . $extension : '');
    }
}

if (!function_exists('activity_icon')) {
    /**
     * Returns icon + color class for timeline
     * $log = row from lead_activity_logs (with decoded old_data/new_data/meta if possible)
     */
    function activity_icon(array $log): array
    {
        $module = strtolower((string)($log['module'] ?? ''));
        $action = strtolower((string)($log['action'] ?? ''));

        // default
        $icon = 'fa-regular fa-note-sticky';
        $cls  = 'text-secondary';

        if (in_array($module, ['lead', 'leads'], true)) {
              $icon = 'fa-regular fa-user';
              $cls  = 'text-primary';
          }

          if ($module === 'quotation') {
              $icon = 'fa-regular fa-file-lines';
              $cls  = in_array($action, ['approved'], true) ? 'text-success' : 'text-warning';
          }

          if ($module === 'consent') {
              $icon = 'fa-regular fa-file-signature';
              $cls  = in_array($action, ['approved', 'signed'], true) ? 'text-success' : 'text-info';
          }

          if ($module === 'salesform') {
              $icon = 'fa-regular fa-clipboard';
              $cls  = 'text-primary';
          }

          if ($module === 'communication') {
              $icon = 'fa-regular fa-paper-plane';
              $cls  = 'text-info';
          }

        if ($module === 'follow_up') {
            $icon = 'fa-regular fa-calendar-check';
            $cls  = ($action === 'closed') ? 'text-success' : 'text-info';
        }

        if ($module === 'leads_product') {
            // Try to find pid from new_data/old_data/meta
            $pid = null;

            foreach (['new_data','old_data'] as $k) {
                if (!empty($log[$k]) && is_array($log[$k])) {
                    // can be single row OR list
                    if (isset($log[$k]['pid'])) $pid = (int)$log[$k]['pid'];
                    elseif (isset($log[$k][0]['pid'])) $pid = (int)$log[$k][0]['pid'];
                }
            }

            // fallback by product name in title
            $title = strtolower((string)($log['title'] ?? ''));

            if ($pid === 1 || str_contains($title, 'panel')) {
                $icon = 'fa-solid fa-solar-panel';   // 🔆
                $cls  = 'text-warning';
            } elseif ($pid === 2 || str_contains($title, 'inverter')) {
                $icon = 'fa-solid fa-bolt';          // ⚡
                $cls  = 'text-primary';
            } elseif ($pid === 3 || str_contains($title, 'battery')) {
                $icon = 'fa-solid fa-battery-full';  // 🔋
                $cls  = 'text-success';
            } else {
                $icon = 'fa-solid fa-box';
                $cls  = 'text-secondary';
            }
        }

        // action styling override (delete = danger)
        if (in_array($action, ['deleted','delete'], true)) {
            $cls = 'text-danger';
            $icon = 'fa-regular fa-trash-can';
        }

        return ['icon' => $icon, 'class' => $cls];
    }
}

if (!function_exists('getGooglePlaceUrl')) {
	
    function getGooglePlaceUrl(string $address): array
    {
        $apiKey = GOOGLE_MAPS_API_KEY;

        if (trim($address) === '') {
            return [
                'status'  => false,
                'message' => 'Address is required.',
            ];
        }

        try {
            $client = \Config\Services::curlrequest();

            $response = $client->get('https://maps.googleapis.com/maps/api/geocode/json', [
                'query' => [
                    'address' => $address,
                    'key'     => $apiKey,
                ],
                'http_errors' => false,
            ]);

            if ($response->getStatusCode() !== 200) {
                return [
                    'status'  => false,
                    'message' => 'Google Geocoding API error (HTTP ' . $response->getStatusCode() . '). Please check your API key.',
                ];
            }

            $json = json_decode($response->getBody(), true);

            if (($json['status'] ?? '') !== 'OK' || empty($json['results'][0])) {
                return [
                    'status'  => false,
                    'message' => $json['status'] ?? 'Geocoding failed.',
                    'data'    => $json,
                ];
            }

            $row     = $json['results'][0];
            $lat     = $row['geometry']['location']['lat'] ?? null;
            $lng     = $row['geometry']['location']['lng'] ?? null;
            $placeId = $row['place_id'] ?? null;

            $placeUrl = '';

            if (!empty($placeId)) {
                $placeUrl = 'https://www.google.com/maps/place/?q=place_id:' . $placeId;
            } elseif ($lat !== null && $lng !== null) {
                $placeUrl = 'https://www.google.com/maps/search/?api=1&query=' . $lat . ',' . $lng;
            } else {
                $placeUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($address);
            }

            return [
                'status'  => true,
                'message' => 'Success',
                'data'    => [
                    'formatted_address' => $row['formatted_address'] ?? '',
                    'lat'               => $lat,
                    'lng'               => $lng,
                    'place_id'          => $placeId,
                    'place_url'         => $placeUrl,
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'status'  => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}

if (! function_exists('pc_zone')) {
    /**
     * Get REC/PC zone by postcode and install date.
     *
     * @param string|int|null $postcode
     * @param string|null $installDate
     * @return string|int
     */
    function pc_zone($postcode, ?string $installDate = null)
    {
        $postcode = trim((string) $postcode);

        if ($postcode === '') { return 'NA'; }

        $year = $installDate ? (int) date('Y', strtotime($installDate)) : (int) date('Y');

        $table = $year >= 2020 ? 'tbl_pc_rating_2020' : 'tbl_pc_rating';

        $db = db_connect();

        $row = $db->table($table)
            ->select('zone')
            ->where('postcode_from <=', $postcode)
            ->where('postcode_to >=', $postcode)
            ->limit(1)
            ->get()
            ->getRowArray();

        return $row['zone'] ?? 'NA';
    }
}
