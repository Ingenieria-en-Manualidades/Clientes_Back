<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MetaController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\Admon\UserController;
use App\Http\Controllers\CalidadController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\AccidentesController;
use App\Http\Controllers\ObjetivoController;
use App\Http\Controllers\Tablero_SaeController;
use App\Http\Controllers\IndicadoresController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\MetaUnidadesController;
use App\Http\Controllers\ClienteUserController;
use App\Http\Controllers\UnidadesDiariasController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\PrivacyPolicyController;
use App\Http\Controllers\ScheduledDetailController;
use App\Http\Controllers\DetailedAssemblyController;
use App\Http\Controllers\OrdenProduccionController;
use App\Http\Controllers\Admon\DashboardController;

// Authentication Routes
Route::post('login', [AuthController::class, 'login']);
Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::post('/generartoken', [AuthController::class, 'generateToken']);
Route::post('/enviarEmailContraseña', [AuthController::class, 'sendRecoveryEmail']);
Route::get('/verificarToken/{token}', [AuthController::class, 'setVerificarToken']);
Route::post('/verificarTokenLogin', [AuthController::class, 'setVerificarLogin'])->middleware('auth:sanctum');
Route::get('borrarToken/{token}', [AuthController::class, 'deleteToken']);

// User Routes
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
Route::get('/roles', [RolePermissionController::class, 'getRoles']);
Route::get('roles-clientes', [UserController::class, 'getRolesAndClientes']);
Route::post('/updatePassword', [UserController::class, 'updatePassword']);
Route::post('/updatePasswordExpiration', [AuthController::class, 'updatePassword'])->middleware('auth:sanctum');

// Meta Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/guardarMeta', [MetaController::class, 'create']);
    Route::post('/listarMetas', [MetaController::class, 'list']);
});

Route::middleware('auth:sanctum')->group(function () {
    // Calidad Routes
    Route::post('/guardarCalidad', [CalidadController::class, 'create']);
    Route::post('/listarCalidades', [CalidadController::class, 'list']);
    Route::post('/verificarCalidad', [CalidadController::class, 'verificarValores']);

    // Accidentes Routes
    Route::post('/guardarAccidente', [AccidentesController::class, 'create']);
});

// Objetivos Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/guardarObjetivos', [ObjetivoController::class, 'create']);
    Route::post('/listarObjetivos', [ObjetivoController::class, 'list']);
    Route::post('/actualizarObjetivos', [ObjetivoController::class, 'update']);
});

// Tablero Routes
Route::post('/guardarTablero', [Tablero_SaeController::class, 'create']);
Route::post('/scheduled-detail/preview', [ScheduledDetailController::class, 'previewExcel']);
Route::post('/scheduled-detail/store', [ScheduledDetailController::class, 'store']);
Route::get('/scheduled-detail', [ScheduledDetailController::class, 'index']);
Route::post('/detailed-assembly/preview', [DetailedAssemblyController::class, 'previewExcel']);
Route::post('/detailed-assembly/store', [DetailedAssemblyController::class, 'store']);
Route::get('/detailed-assembly', [DetailedAssemblyController::class, 'index']);
Route::post('/orden-produccion/preview', [OrdenProduccionController::class, 'preview']);
Route::post('/orden-produccion/store', [OrdenProduccionController::class, 'store']);

// Permission Routes
Route::get('/getListPermissions', [PermissionController::class, 'getListPermissions']);
Route::post('/createPermission', [PermissionController::class, 'storeFrontend'])->middleware('auth:sanctum');
Route::post('/relacionarUsuarioPermiso', [PermissionController::class, 'guardarUserPermission']);
Route::get('/getAdminRoles', [RolePermissionController::class, 'getRolesFrontend']);
Route::get('/getDisabledAdminRoles', [RolePermissionController::class, 'getDisabledRolesFrontend']);
Route::post('/createRole', [RolePermissionController::class, 'storeFrontend']);
Route::put('/updateRole/{id}', [RolePermissionController::class, 'updateFrontend']);
Route::put('/disableRole/{id}', [RolePermissionController::class, 'disableFrontend']);
Route::put('/restoreRole/{id}', [RolePermissionController::class, 'restoreFrontend']);

////////////////////////////////////
// Cliente_user Routes
Route::get('/getClientsByUserId', [ClienteUserController::class, 'getClientsByUserId']);
//-----------------------------------getClientsByIds

////////////////////////////////////
// Clientes Routes
Route::get('/getClients', [ClienteController::class, 'getClients']);
Route::get('/getClientsByIds/{arrayIds}', [ClienteController::class, 'getClientsByIds']);
Route::get('/getUsersByClient/{id}', [ClienteController::class, 'getUsersByClientId']);
Route::post('/createClient', [ClienteController::class, 'createClient']);
Route::post('/syncClients', [ClienteController::class, 'syncClients']);
Route::put('/setStatusClient/{id}', [ClienteController::class, 'setStatusClient']);
Route::put('/updateClient/{id}', [ClienteController::class, 'updateClient']);
//-----------------------------------

Route::middleware('auth:sanctum')->group(function () {
    // File Routes
    // Route::get('/createFile', [CalidadController::class, 'createFile']);
    Route::post('/guardarArchivo', [FileController::class, 'saveFileCalidad']);
    Route::post('/listarArchivos', [FileController::class, 'store']);
    Route::post('/descargar-pdf', [FileController::class, 'downloadFile']);
    Route::post('/deleteFile', [FileController::class, 'delete']);

    ////////////////////////////////////
    // Unidades Mensuales Routes
    Route::post('/metaUnidadesExists', [MetaUnidadesController::class, 'exists']);
    Route::post('/createMetaUnidades', [MetaUnidadesController::class, 'create']);
    Route::post('/createMetaUnidadesMasivo', [MetaUnidadesController::class, 'createBulk']);
    Route::post('/replaceMetaUnidadesMasivo', [MetaUnidadesController::class, 'replaceBulk']);
    Route::put('/updateMetaUnidades', [MetaUnidadesController::class, 'update']);
    Route::post('getListUnidadesMeta', [MetaUnidadesController::class, 'list']);
    Route::get('getMetaUnidades/{meta_unidades_id}', [MetaUnidadesController::class, 'getMetaUnidades']);
    Route::get('getAreas/{clienteID}', [MetaUnidadesController::class, 'getAreasImec']);
    //-----------------------------------

    ////////////////////////////////////
    // Unidades Diarias Routes
    Route::post('/createUnidadesDiarias', [UnidadesDiariasController::class, 'create']);
    Route::post('/createUnidadesDiariasMasivo', [UnidadesDiariasController::class, 'createBulk']);
    Route::post('/updateUnidadesDiarias', [UnidadesDiariasController::class, 'update']);
    Route::get('/getListUnidadesDiarias/{meta_unidades_id}', [UnidadesDiariasController::class, 'list']);
    Route::get('/getUnidadesDiariaID/{unidades_diaria_id}', [UnidadesDiariasController::class, 'getUnidadesDiariaID']);
    //-----------------------------------
});

////////////////////////////////////
// Survey Routes
Route::post('/saveSurvey', [SurveyController::class, 'setSaveSurvey']);
Route::get('/listCharges', [SurveyController::class, 'getListCharges']);
Route::get('/listClients', [SurveyController::class, 'getListClients']);
Route::get('/getUsersBySurveyClient/{id}', [SurveyController::class, 'getUsersBySurveyClientId']);
Route::put('/updateSurveyClient/{id}', [SurveyController::class, 'updateSurveyClient']);
Route::get('/getInformationUser/{username}', [SurveyController::class, 'getInformationUser']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/policy',        [PrivacyPolicyController::class, 'show']);
    Route::get('/policy/status', [PrivacyPolicyController::class, 'status']);
    Route::post('/policy/accept',[PrivacyPolicyController::class, 'accept']);
});

////////////////////////////////////
// User Routes Frontend
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/getUsers', [UserController::class, 'getUsers']);
    Route::get('/getRoles', [UserController::class, 'getRoles']);
    Route::get('/resetUser/{id}', [UserController::class, 'resetUser']);
    Route::post('/createUser', [UserController::class, 'storeFrontend']);
    Route::put('/updateUser/{id}', [UserController::class, 'updateFrontend']);
    Route::put('/setStatusUser/{id}', [UserController::class, 'setStatusUser']);
    Route::get('/getDataUserId/{id}', [UserController::class, 'getInformationUserById']);
    Route::get('/getEmployeesImec/{clients_id}', [UserController::class, 'getEmployeesImecByClientsId']);
});
Route::get('/metrics/dashboard', [DashboardController::class, 'metrics'])->middleware('auth:sanctum');
Route::get('/metrics/monthly', [DashboardController::class, 'monthlyMetrics'])->middleware('auth:sanctum');
Route::post('/metrics/module-access', [DashboardController::class, 'trackModuleAccess'])->middleware('auth:sanctum');
Route::get('/getDailyUnitsOfDay/{date}/{client_id}', [UnidadesDiariasController::class, 'getDailyUnitsOfDay']); //API GROOT
