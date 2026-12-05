@php
    $checkoutCountry = old('country', $user->country ?? '');
    if (!$checkoutCountry) $checkoutCountry = 'AO';
    $checkoutHasProfile = $user && $user->first_name && $user->last_name && $user->email && $user->phone;
@endphp
<div class="form-checkout" id="form-checkout">
    <input type="hidden" name="code" value="{{$booking->code}}">
    <div class="form-section kn-checkout-customer">
        @if($checkoutHasProfile)
            <div class="kn-checkout-summary">
                <div class="kn-checkout-summary-heading"><strong>{{__('Your details')}}</strong><a href="#" class="kn-checkout-edit">{{__('Edit')}}</a></div>
                <div>{{$user->first_name}} {{$user->last_name}}</div>
                <div>{{$user->email}}</div>
                <div>{{$user->phone}}</div>
                <div>{{get_country_name($checkoutCountry)}}</div>
            </div>
        @endif
        <div class="row kn-checkout-fields @if($checkoutHasProfile) kn-checkout-fields-collapsed @endif">
            @if(is_enable_guest_checkout() && is_enable_registration())
                <div class="col-12"><div class="form-group"><label for="confirmRegister"><input type="checkbox" name="confirmRegister" id="confirmRegister" value="1"> {{__('Create a new account?')}}</label></div></div>
            @endif
            @if(is_enable_guest_checkout())
                <div class="col-12 d-none" id="confirmRegisterContent"><div class="row">
                    <div class="col-md-6"><div class="form-group"><label>{{__('Password')}} <span class="required">*</span></label><input type="password" class="form-control" name="password" autocomplete="off"></div></div>
                    <div class="col-md-6"><div class="form-group"><label>{{__('Password confirmation')}} <span class="required">*</span></label><input type="password" class="form-control" name="password_confirmation" autocomplete="off"></div></div>
                </div><hr></div>
            @endif
            <div class="col-md-6"><div class="form-group"><label>{{__('First Name')}} <span class="required">*</span></label><input type="text" class="form-control" value="{{old('first_name',$user->first_name ?? '')}}" name="first_name"></div></div>
            <div class="col-md-6"><div class="form-group"><label>{{__('Last Name')}} <span class="required">*</span></label><input type="text" class="form-control" value="{{old('last_name',$user->last_name ?? '')}}" name="last_name"></div></div>
            <div class="col-md-6"><div class="form-group"><label>{{__('Email')}} <span class="required">*</span></label><input type="email" class="form-control" value="{{old('email',$user->email ?? '')}}" name="email"></div></div>
            <div class="col-md-6"><div class="form-group"><label>{{__('Phone')}} <span class="required">*</span></label><input type="text" class="form-control" value="{{old('phone',$user->phone ?? '')}}" name="phone"></div></div>
            <div class="col-md-6 kn-checkout-address d-none"><div class="form-group"><label>{{__('Address line 1')}}</label><input type="text" class="form-control" value="{{old('address_line_1',$user->address ?? '')}}" name="address_line_1"></div></div>
            <div class="col-md-6 kn-checkout-address d-none"><div class="form-group"><label>{{__('Address line 2')}}</label><input type="text" class="form-control" value="{{old('address_line_2',$user->address2 ?? '')}}" name="address_line_2"></div></div>
            <div class="col-md-6 kn-checkout-address d-none"><div class="form-group"><label>{{__('City')}}</label><input type="text" class="form-control" value="{{old('city',$user->city ?? '')}}" name="city"></div></div>
            <div class="col-md-6 kn-checkout-address d-none"><div class="form-group"><label>{{__('State/Province/Region')}}</label><input type="text" class="form-control" value="{{old('state',$user->state ?? '')}}" name="state"></div></div>
            <div class="col-md-6 kn-checkout-address d-none"><div class="form-group"><label>{{__('ZIP code/Postal code')}}</label><input type="text" class="form-control" value="{{old('zip_code',$user->zip_code ?? '')}}" name="zip_code"></div></div>
            <div class="col-md-6"><div class="form-group"><label>{{__('Country')}} <span class="required">*</span></label><select name="country" class="form-control"><option value="">{{__('-- Select --')}}</option>@foreach(get_country_lists() as $id=>$name)<option @if($checkoutCountry == $id) selected @endif value="{{$id}}">{{$name}}</option>@endforeach</select></div></div>
        </div>
        <div class="form-group kn-checkout-nif"><label for="booking-nif">{{__('NIF (for invoice)')}} <small>({{__('optional')}})</small></label><input id="booking-nif" type="text" name="nif" class="form-control" value="{{old('nif',$user->nif ?? '')}}" minlength="9" maxlength="14" pattern="[A-Za-z0-9]{9,14}" autocomplete="off"><small>{{__('Enter 9 to 14 letters or numbers.')}}</small></div>
        <details class="form-group kn-checkout-notes"><summary>{{__('Add a message for the host')}}</summary><textarea name="customer_notes" cols="30" rows="3" class="form-control" placeholder="{{__('Arrival time, special requests...')}}">{{old('customer_notes')}}</textarea></details>
        <script>document.addEventListener('click',function(e){var a=e.target.closest('.kn-checkout-edit');if(a){e.preventDefault();var box=a.closest('.kn-checkout-customer');box.querySelector('.kn-checkout-fields').classList.toggle('kn-checkout-fields-collapsed');}});</script>
    </div>

    @include ('Booking::frontend/booking/checkout-passengers')
    @include ('Booking::frontend/booking/checkout-deposit')
    @include ($service->checkout_form_payment_file ?? 'Booking::frontend/booking/checkout-payment')

    @php $term_conditions = setting_item('booking_term_conditions'); @endphp
    <div class="form-group"><label class="term-conditions-checkbox"><input type="checkbox" name="term_conditions"> {{__('I have read and accept the')}} <a target="_blank" href="{{get_page_url($term_conditions)}}">{{__('terms and conditions')}}</a></label></div>
    @if(setting_item("booking_enable_recaptcha"))<div class="form-group">{{recaptcha_field('booking')}}</div>@endif
    <div class="html_before_actions"></div>
    <p class="alert-text mt10" v-show="message.content" v-html="message.content" v-bind:class="{'danger':!message.type,'success':message.type}"></p>
    <div class="form-actions"><button class="btn btn-danger" @click="doCheckout">{{__('Submit')}} <i class="fa fa-spin fa-spinner" v-show="onSubmit"></i></button></div>
</div>
