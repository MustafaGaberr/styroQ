<template>
    <!--begin::Modal-->  
    <div class="modal fade" id="adminModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form @submit.prevent="form.id ? update() : store()" class="modal-content">
                <div class="modal-header">
                    <h5 v-if="form.id" class="modal-title">{{$t('public.editItem',{item:$t('admins.single')})}}</h5>
                    <h5 v-else class="modal-title">{{ $t('public.addNewItem',{item:$t('admins.single')}) }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div> 
                <div class="modal-body row"> 
                    <div class="col-12 mt-3">
                        <AlertErrors :form="form" />
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> {{$t('admins.name')}}</label>
                        <input v-model="form.name" type="text" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('name') }">
                        <has-error :form="form" field="name"></has-error>
                    </div>  
                    <div class="col-md-12 mt-3">
                        <label> {{$t('admins.phone')}}</label>
                        <input v-model="form.phone" type="text" autocomplete="off" 
                        class="form-control" :class="{ 'is-invalid': form.errors.has('phone') }">
                        <has-error :form="form" field="phone"></has-error>
                    </div>   
                    
                    <div class="col-md-6 mt-3">
                        <label> {{$t('admins.password')}}</label>
                        <input v-model="form.password" type="password" autocomplete="off" 
                        class="form-control" :class="{ 'is-invalid': form.errors.has('password') }">
                    </div>  
                    <div class="col-md-6 mt-3">
                        <label> {{$t('admins.passwordConfirmation')}}</label>
                        <input v-model="form.password_confirmation" type="password" autocomplete="off" 
                        class="form-control" :class="{ 'is-invalid': form.errors.has('password_confirmation') }">
                    </div>  
                    <div class="col-md-12 mt-3">
                        <has-error :form="form" field="password"></has-error>
                        <has-error :form="form" field="password_confirmation"></has-error>
                    </div>  
                </div> 
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" >{{$t('public.close')}}</button>
                    <button v-if="form.id" type="submit" class="btn btn-primary" >{{$t('public.edit')}}</button>
                    <button v-else type="submit" class="btn btn-primary" >{{$t('public.save')}}</button>
                </div>
            </form>
        </div>
    </div>
    <!--end::Modal-->
</template>

<script>
import {Form} from 'vform'
import {HasError,AlertErrors} from 'vform/src/components/bootstrap5'

export default {
    components: {HasError,AlertErrors},
    props: ['fetchData'],
    data() {
        return {
            form: new Form({
                id:null,name:null,phone:null,password:null,password_confirmation:null
            }),
            errors:null,
        };
    }, 
    methods: {
        create(){
            this.form.reset();
            this.errors=null;
            $('#adminModal').modal('show');
        },
        store(){ 
            this.form.post("admins").then(({data}) => {
                this.fetchData();
                $('#adminModal').modal('hide');
            }).catch((error) => {this.errors=error.response.data.errors_bag})
        },  
        edit(form){ 
            this.form.fill(form);
            this.errors=null;
            $('#adminModal').modal('show');
        },
        update(){
            this.form.put("admins/"+this.form.id).then(({data}) => {
                this.fetchData();
                $('#adminModal').modal('hide');
            }).catch((error) => {console.log("Error......")})
        },  
        destroy(id) {
            this.$swal.fire({
                title: 'Warning',text: 'Are You Sure You Want To Delete This Supplier ?',
                confirmButtonText: this.$t('public.yes')+" ,"+this.$t('public.delete'),
                confirmButtonColor: '#3085d6',cancelButtonColor: '#d33',
                cancelButtonText: this.$t('public.cancel'),
                icon: this.$t('public.warning'),showCancelButton: true,
            }).then((result) => {
                if (result.value) {
                    this.$axios.delete('admins/'+id).then(response => {
                        this.$swal.fire(this.$t('public.done'), this.$t('public.deletedSuccessfully'), 'success');
                        this.fetchData();
                    }).catch(() => {
                        this.$swal.fire({icon: 'error',title: 'Sorry',text: 'An error occurred, please try again',}); 
                    });
                }
            })
        },
    },
}
</script>
