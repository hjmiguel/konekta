<?php

	namespace Modules\User\Emails;

	use App\User;
	use Illuminate\Bus\Queueable;
	use Illuminate\Mail\Mailable;
	use Illuminate\Queue\SerializesModels;

	class EmailUserVerifyRegister extends Mailable
	{
		use Queueable, SerializesModels;

		const CODE = [
			'first_name'    => '[first_name]',
			'last_name'     => '[last_name]',
			'name'          => '[name]',
			'email'         => '[email]',
			'button_verify' => '[button_verify]',
		];

		public $user;
		public $url;

		public function __construct(User $user, $url)
		{
			$this->user = $user;
			$this->url = $url;
		}


		public function build()
		{
			$subject = setting_item("subject_email_verify_register_user");
			if (empty(setting_item("subject_email_verify_register_user"))) {
				$subject = __('[:site_name] Verify Register', ['site_name' => setting_item('site_title')]);
			} else {
				$subject = $this->replaceSubjectEmail($subject);
			}

			if (!empty(setting_item('content_email_verify_register_user'))) {
				$body = $this->replaceContentEmail(setting_item_with_lang('content_email_verify_register_user', app()->getLocale()));
			} else {
				$body = $this->defaultBody();
			}
			return $this->subject($subject)->view('User::emails.verify-registered')->with(['content' => $body]);
		}

		public function replaceSubjectEmail($subject)
		{
			if (!empty($subject)) {
				foreach (self::CODE as $item => $value) {
					if (method_exists($this, $item)) {
						$replace = $this->$item();
					} else {
						$replace = '';
					}
					$subject = str_replace($value, $replace, $subject);
				}
			}
			return $subject;
		}

		public function replaceContentEmail($content)
		{
			if (!empty($content)) {
				foreach (self::CODE as $item => $value) {

					if($item == "button_verify") {
						$content = str_replace($value, $this->buttonVerify(), $content);
					}

					$content = str_replace($value, @$this->user->$item, $content);



				}
			}
			return $content;
		}


		public function defaultBody()
		{
			$body = '
            <h1>' . __('Hello!') . '</h1>
            <p>' . __('Please click the button below to verify your email address.') . '</p>
            <p style="text-align: center">' . $this->buttonVerify() . '</p>
            <p>' . __('If you did not create an account, no further action is required.') . '</p>
            <p>' . __('Regards') . ',<br>' . e(setting_item('site_title', 'Konekta')) . '</p>';
			return $body;
		}

		public function buttonVerify()
		{
			$text = __('Verify Email Address');
			$button = '<a style="border-radius: 3px;
                color: #fff;
                display: inline-block;
                text-decoration: none;
                background-color: #E21C5B;
                border-top: 10px solid #E21C5B;
                border-right: 18px solid #E21C5B;
                border-bottom: 10px solid #E21C5B;
                border-left: 18px solid #E21C5B;" href="' . $this->url . '">' . $text . '</a>';
			return $button;
		}

	}
