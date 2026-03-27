<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserBusinessController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\Auth\RegisterController;
use App\Business;
use App\Category;
use App\Rating;
use App\Promotion;
use App\Address;
use App\User;
use App\UserMeta;
use Carbon\Carbon;
use Eloquent\Lcs\LcsSolver;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Auth::routes();

Route::get('register/verify/{confirmationCode}' , [RegisterController::class, 'confirm'])->name('confirmation_path');
Route::get('/' , [HomeController::class, 'index']);

Route::middleware('auth')->group(function(){
    Route::get("/logout" , function(){
        if(Auth::user()) {
            Auth::logout();
        }
        return redirect('/login');
    });

    Route::get('/home' , [HomeController::class, 'index'])->name('home');
});

Route::middleware('auth')->group(function(){
    Route::get('/user/profile' , [UserController::class, 'profile']);
    Route::post('/user/editprofile' , [UserController::class, 'editProfile']);
    Route::post('/review/{business}' , [UserController::class, 'reviewBusiness']);
    Route::post('/review/edit/{business}' , [UserController::class, 'editReviewBusiness']);
    Route::get('/business/review/delete/{business}' , [UserController::class, 'deleteReview']);
    Route::get('/business/rate/{business}' , [UserController::class, 'rateBusiness']);
    Route::get('/business/rate/delete/{business}' , [UserController::class, 'deleteRate']);
});

Route::get('/business/{id}' , [UserBusinessController::class, 'getBusiness'])->where('id' , '[0-9]+');
Route::get('business/profile/{business}' , function(Business $business){
    $rating = (new SearchController())->getBusinessRatings($business);
    return view('business.profile2' , ['business' => $business]);
});

Route::middleware('auth')->group(function(){
    Route::get('mybusinesses' , function(){
        $myBusinesses = Auth::user()->businesses;
        return view('business.mybusinesses' , ['myBusinesses' => $myBusinesses]);
    });

    Route::delete('/business/{business}' , [UserBusinessController::class, 'deleteBusiness']);
    Route::get('/business/add' , [UserBusinessController::class, 'addBusinessForm']);
    Route::post('/business/add' , [UserBusinessController::class, 'addNewBusiness']);
    Route::get('/business/edit/{business}' , [UserBusinessController::class, 'getEditBusinessForm'])->where('business' , '[0-9]+');
    Route::post('/business/edit/{business}' , [UserBusinessController::class, 'updateBusiness'])->where('business' , '[0-9]+');
    Route::get('/business/request/promotion/{business}/{days}' , [UserBusinessController::class, 'requestPromotion']);
});

Route::middleware('admin')->group(function(){
    Route::get('/admin/dashboard' , [AdminDashboardController::class, 'dashboardHome']);
    Route::get('/admin/user/newusers' , [AdminDashboardController::class, 'showNewUsers']);
    Route::get('/admin/user/all' , [AdminDashboardController::class, 'showAllUsers']);
    Route::get('/admin/deleteuser/{user}' , [AdminDashboardController::class, 'deleteUser']);
    Route::get('/admin/addadmin/{user}' , [AdminDashboardController::class, 'addAsAdmin']);
    Route::get('/admin/user/verify/{user}' , [AdminDashboardController::class, 'verifyUser']);
    Route::get('/admin/business/all' , [AdminDashboardController::class, 'showBusinesses']);
    Route::get('/admin/business/new' , [AdminDashboardController::class, 'showNewBusinesses']);
    Route::get('/admin/business/delete/{business}' , [AdminDashboardController::class, 'deleteBusiness']);
    Route::get('/admin/business/verify/{business}' , [AdminDashboardController::class, 'verifyBusiness']);
    Route::get('/admin/promotion/requests' , [AdminDashboardController::class, 'showPromotionRequests']);
    Route::get('/promote/{business}' , [AdminDashboardController::class, 'promoteBusiness']);
    Route::get('/admin/promotedbusinesses' , [AdminDashboardController::class, 'showPromotedBusiness']);
});

Route::get('search' , [SearchController::class, 'getSearchPage']);
Route::get('/search/map' , [SearchController::class, 'mapSearch']);
Route::get('/search/map/{latitude}/{longitude}/{distance?}/{category?}' , [SearchController::class, 'getMapSearch']);
Route::get('/search/results' , [SearchController::class, 'getSearchResult']);
Route::get('/categories/{category}/{category_name?}' , [SearchController::class, 'getCategorySearch']);
Route::get('/lcs/{key}' , [SearchController::class, 'lcsSearch']);
Route::get('/categories' , function(){
    $cats               = Category::all();
    $topRatedBusinesses = (new Rating())->topRatedBusinesses;
    return view('search.categories' , ['categories'        => $cats ,
                                       'popularBusinesses' => $topRatedBusinesses]);
});

Route::get('/business/uploads/{url?}' , [ImageController::class, 'getBusinessUploads']);
Route::get('business/profilepic/{url}' , [ImageController::class, 'getBusinessProfilePic']);
Route::get('/business/profile.jpg' , [ImageController::class, 'getDefaultBusinessProfilePic']);

Route::middleware('auth')->group(function(){
    Route::get('/businessowner' , function(Business $business){
        $user = $business->find(1)->user()->get();
        dump($user);
    });

    Route::get('/bcategory' , function(Business $business){
        $cats = $business->find(1)->categories()->get();
        foreach($cats as $cat) {
            echo $cat->category_name;
        }
    });

    Route::get('/busproducts' , function(Business $business){
        $products = $business->find(1)->products()->get();
        foreach($products as $product) {
            dump($product);
        }
    });

    Route::get('/getcatbusiness' , function(){
        $one  = Business::find(1)->first();
        $cats = $one->categories()->get();
        foreach($cats as $category) {
            dump($cats);
        }
    });

    Route::get('/address' , function(){
        $user = User::find(1)->first();
        foreach($user->address()->get() as $add) {
            $add->zip_code = 0;
            $add->save();
        }
    });

    Route::get('/products' , function(){
        $products = Business::find(1)->first()->products();
        foreach($products as $product) {
            echo $product->name;
        }
    });

    Route::get('/usermeta' , function(){
        $userMetas = UserMeta::where('user_id' , '=' , Auth::id())->get();
        foreach($userMetas as $userMeta) {
            echo $userMeta->role;
        }
    });

    Route::get('factory' , function(){
         // Modern factories work differently, this will likely need update later
    });

    Route::get('/addressable' , function(){
        $add = Address::find(152);
        $b = $add->addressable;
        dump($b);
    });

    Route::get('/subcategories' , function(){
        $categories = Category::find(1);
        $sub        = $categories->children;
        dump($categories);
        dump($sub);
    });
});

Route::get('/fbnb' , function(){
    config('app.env');
    echo config('najikme.formbindings.newbusiness.name');
});

Route::get("/template" , function(){
    return view('admin.template');
});

Route::get('/isadmin' , function(User $user){
    echo $user->isAdmin;
});

Route::get('result' , function(){
    return view("search.results");
});

Route::get('landing' , function(){
    return view("landing");
});

Route::get('gallery' , function(){
    return view("gallery");
});

Route::get('component' , function(){
    return view("component");
});

Route::get('/deleteFarBusiness42423de', function(){
    $businesses = Business::all();
    DB::beginTransaction();
    try {
        $businesses->each(function($business){
            if($business->address == null) {
                $business->delete();
            }
            elseif($business->address->latitude < 26 || $business->address->latitude > 28) {
                $business->address->delete();
                $business->delete();
            }
            elseif($business->address->longitude < 83 || $business->address->longitude > 85) {
                $business->address->delete();
                $business->delete();
            }
        });
    } catch(Exception $exception) {
        DB::rollBack();
        echo 'failed';
    }
    DB::commit();
});
