<?php

namespace Config;

use CodeIgniter\Config\BaseService;
use Modules\Leads\Services\LeadActivityLogger;
use Modules\Leads\Services\ActivityValueResolver;
use Modules\Leads\Services\leadActivityTitleBuilder;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    /*
     * public static function example($getShared = true)
     * {
     *     if ($getShared) {
     *         return static::getSharedInstance('example');
     *     }
     *
     *     return new \CodeIgniter\Example();
     * }
     */
	 
	public static function leadActivityLogger(bool $getShared = true)
	{
		if ($getShared) {
			return static::getSharedInstance('leadActivityLogger');
		}

		return new LeadActivityLogger(db_connect());
	}
	
	public static function activityValueResolver(bool $getShared = true)
	{
		if ($getShared) return static::getSharedInstance('activityValueResolver');
		return new ActivityValueResolver(db_connect());
	}
	
	public static function leadActivityTitleBuilder(bool $getShared = true)
	{
		if ($getShared) return static::getSharedInstance('leadActivityTitleBuilder');

		return new LeadActivityTitleBuilder(service('activityValueResolver'));
	}
	
	public static function opensolar(bool $getShared = true)
	{
		$base = env('OPENSOLAR_BASE_URL');
		$tok  = env('OPENSOLAR_BEARER_TOKEN');
		$org  = (int) env('OPENSOLAR_ORG_ID');

		return new \App\Services\OpenSolarService($base, $tok, $org);
	}
	
	public static function consentService(bool $getShared = true)
	{
		if ($getShared) return static::getSharedInstance('consentService');

		return new Modules\Consent\Services\ConsentService(
			db_connect(),
			new Modules\Consent\Models\LeadConsentEventModel(),
			new Modules\Consent\Models\LeadConsentTokenModel()
		);
	}
	
	public static function imageGallery($getShared = true)
	{
		if ($getShared) {
			return static::getSharedInstance('imageGallery');
		}
		return new \App\Services\ImageGalleryService(db_connect());
	}

	public static function s3(bool $getShared = true)
	{
		if ($getShared) {
			return static::getSharedInstance('s3');
		}
		return new \App\Services\S3Service();
	}

	public static function acl(bool $getShared = true)
	{
		if ($getShared) {
			return static::getSharedInstance('acl');
		}
		return new \App\Services\AclService();
	}

	public static function notification(bool $getShared = true)
	{
		if ($getShared) {
			return static::getSharedInstance('notification');
		}
		return new \App\Services\NotificationService();
	}

	public static function pylon(bool $getShared = true)
	{
		if ($getShared) {
			return static::getSharedInstance('pylon');
		}
		return new \App\Services\PylonApiService();
	}

}
