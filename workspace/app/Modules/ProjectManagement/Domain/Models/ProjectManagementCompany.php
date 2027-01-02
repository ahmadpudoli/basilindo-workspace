<?php

namespace App\Modules\ProjectManagement\Domain\Models;

use Core\Models\Company as CoreCompany;

class ProjectManagementCompany extends CoreCompany
{
    protected $connection = 'project_management';
    protected $table = 'core_companies';
}
