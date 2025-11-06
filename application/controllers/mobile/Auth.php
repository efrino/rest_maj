 <?php defined('BASEPATH') or exit('No direct script access allowed');

	use \Firebase\JWT\JWT;

	class Auth extends BD_Controller
	{
		public $data = [];

		public function __construct()
		{
			parent::__construct();
			$this->load->database();
			$this->load->library(['ion_auth', 'pagination', 'form_validation']);
			$this->ion_auth->set_error_delimiters("", "");
			$this->lang->load('auth');
		}
		public function check_connection_post()
		{
			$this->auth();
			$this->set_response(['status' => 200], REST_Controller::HTTP_OK); //This is the respon if success
		}
		public function login_post()
		{
			$remember = false;
			$this->set_response(['status' => $this->post('identity')], REST_Controller::HTTP_UNAUTHORIZED); //This is the respon if failed
			sleep(1);
			if ($this->ion_auth->login($this->post('identity'), $this->post('password'), $remember)) {
				$token['id'] = $this->post('password');  //From here
				$token['username'] = $this->post('identity');
				$date = new DateTime();
				$token['iat'] = $date->getTimestamp();
				$token['exp'] = $date->getTimestamp() + 60 * 60 * 24 * 30; //30 Hari
				$kunci = $this->config->item('thekey');
				$output['token'] = JWT::encode($token, $kunci); //This is the output token
				$this->set_response($output, REST_Controller::HTTP_OK); //This is the respon if success
			} else {
				$this->form_validation->set_error_delimiters("-", "-");
				$this->set_response(['status' => $this->ion_auth->errors()], REST_Controller::HTTP_UNAUTHORIZED); //This is the respon if failed
			}
		}
	}
