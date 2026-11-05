<template>
	<div class="authincation d-flex flex-column flex-lg-row flex-column-fluid" id="kt_login">
		<div class="login-aside text-center  d-flex flex-column flex-row-auto">
			<div class="d-flex flex-column-auto flex-column pt-lg-40 pt-15">
				<a href="/" class="text-center mb-4 pt-5">
					<img :src="'/assets/images/logo.png'" class="w-100 ps-5" alt="">
				</a>
				<h3 class="mb-2">Welcome back!</h3>
				<p>User Experience & Interface Design <br>Strategy SaaS Solutions</p>
			</div>
			<div class="aside-image" style="background-image:url(/assets/images/background/pic1.svg);"></div>
		</div>
		<div class="container flex-row-fluid d-flex flex-column justify-content-center position-relative overflow-hidden p-7 mx-auto">
			<div class="d-flex justify-content-center h-100 align-items-center">
				<div class="authincation-content style-2">
					<div class="row no-gutters">
						<div class="col-xl-12 tab-content">
							<div id="sign-up" class="auth-form tab-pane fade form-validation">
								<form id="dz_login_signup_form" class="form-validate">
									<h3 class="text-center mb-4 text-white">Sign up your account</h3>
									<div class="form-group">
										<label class="mb-1 text-white"   for="val-username"><strong>Username</strong></label>
										<div>
											<input type="text" class="form-control" id="val-username" name="val-username" placeholder="Enter a username..">
										</div>
									</div>
									<div class="form-group">
										<label class="mb-1 text-white"  for="val-email"><strong>Email</strong></label>
										<div>
											<input type="email" class="form-control" name="val-email" placeholder="hello@example.com">
										</div>
									</div>
									<div class="form-group">
										<label class="mb-1 text-white"  for="val-password"><strong>Password</strong></label>
										<div>
											<input type="password" class="form-control"  name="val-password" value="Password">
										</div>
									</div>
									<div class="form-group text-center mt-4">
										<button type="submit" class="btn btn-primary btn-block" id="dz-signup-submit" >Sign up</button>
									</div>
								</form>
								<div class="new-account mt-3">
									<p>Already have an account? <a class="text-primary" href="#sign-in" data-toggle="tab">Sign in</a></p>
								</div>
							</div>
							<div id="sign-in" class="auth-form tab-pane fade  show active form-validation">
								<form  @submit.prevent="login" id="dz_login_signin_form"  class="form-validate">
									<h3 class="text-center mb-4 text-white">Sign In Your Account</h3>
									<div class="form-group">
										<label class="mb-1"  for="val-email"><strong>Email</strong></label>
										<div>
											<input :class="{ 'is-invalid': form.errors.has('email') }" v-model="form.email" type="email" class="form-control" placeholder="Email" name="val-email" >
										</div>
									</div>
									<div class="form-group">
										<label class="mb-1"><strong>Password</strong></label>
										<input :class="{ 'is-invalid': form.errors.has('password') }" v-model="form.password" type="password" class="form-control" placeholder="Password" required aria-label="Password">
									</div>
									<div class="form-row d-flex justify-content-between mt-4 mb-2">
										<div class="form-group">
											<div class="custom-control custom-checkbox ml-1">
												<input type="checkbox" class="custom-control-input" id="basic_checkbox_1">
												<label class="custom-control-label" for="basic_checkbox_1">Remember my preference</label>
											</div>
										</div>
										
									</div>
									<div class="text-center form-group">
										<beat-loader v-if="loader" :loading="loader" color="#028ec5"></beat-loader>
										<button v-else type="submit" class="btn btn-primary btn-block" id="dz-signin-submit">Sign In</button>
									</div>
								</form>
								
							</div>
							<div id="forgot-password" class="auth-form tab-pane fade form-validation">
								<form id="dz_login_forgot_form">
									<h3 class="text-center mb-4 text-white">Forgot Password</h3>
									<div class="form-group">
										<label class="mb-1"  for="val-password"><strong>Enter Password</strong></label>
										<div>
											<input :class="{ 'is-invalid': form.errors.has('password') }" v-model="form.password" name="val-password" type="password" class="form-control" placeholder="Password" required aria-label="Password">
										</div>
									</div>
									<div class="text-center form-group">
										<beat-loader v-if="loader" :loading="loader" color="#5578eb"></beat-loader>
										<button v-else type="submit" class="btn btn-primary btn-block">SUBMIT</button>
									</div>
								</form>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</template>

<script>
import {Form} from 'vform'
import {HasError,AlertErrors} from 'vform/src/components/bootstrap5'
import BeatLoader from 'vue-spinner/src/BeatLoader.vue'
import { UseAuthStore } from '../../stores/auth';
import { mapState, mapActions } from 'pinia'
import Tr from "@/src/i18n/translation"

export default {
	components: {HasError,BeatLoader,AlertErrors},
	computed: { ...mapState(UseAuthStore, {mode:'mode'}) },
	setup() { return { Tr } },
	data() {
		return {
			form: new Form({
				email: null,
				password: null,
				remember: true
			}),
			error:null,
			loader:false
		}
	},
	methods: {
		...mapActions(UseAuthStore, ['userLogin','userLogout']), 
		login() {
			if(!this.loader){ 
				this.error=null;this.loader=true
				this.$axios.defaults.baseURL = '/api'; 
				this.form.post("login").then(({data}) => {
					this.userLogin(data);
					this.$router.push({name:'home'})
				}).catch((error) => {
					this.userLogout();this.loader=false;
				})
			}
			
		}
	},
	
}
</script>
<style scoped> 
@import "./sign-in.css"; 
@import "./style2.css"; 
</style>