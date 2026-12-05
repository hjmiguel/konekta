<?php
use Illuminate\Support\Facades\Route;

// Signed review links sent after completed bookings.
Route::get('/review/booking/{bookingId}', 'ReviewController@bookingForm')->middleware('signed')->name('review.booking.form');
Route::post('/review/booking/{bookingId}', 'ReviewController@addBookingReview')->middleware('signed')->name('review.booking.submit');

//Review
Route::group(['middleware' => ['auth']],function(){
    Route::get('/review',function (){ return redirect('/'); });
    Route::post('/review','ReviewController@addReview')->name('review.store');
});
