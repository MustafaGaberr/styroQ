<template>
    <!--begin::Modal-->  
    <div class="modal fade" id="resourceModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form @submit.prevent="form.id ? update() : store()" class="modal-content">
                <div class="modal-header">
                    <h5 v-if="form.id" class="modal-title">{{$t('public.editItem',{item:$t('resources.single')})}}</h5>
                    <h5 v-else class="modal-title">{{ $t('public.addNewItem',{item:$t('resources.single')}) }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div> 
                <div class="modal-body row"> 
                    <div class="col-12 mt-3">
                        <AlertErrors :form="form" />
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Resource Name (In English)</label>
                        <input v-model="form.name_en" type="text" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('name_en') }">
                        <has-error :form="form" field="name_en"></has-error>
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Resource Name (In Arabic)</label>
                        <input v-model="form.name_ar" type="text" dir="rtl" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('name_ar') }">
                        <has-error :form="form" field="name_ar"></has-error>
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label>Resource Service</label>
                        <v-select :options="categories" label="name" :reduce="val => val.id" :clearable="false"
                            v-model="form.category_id" class="vselect w-100" :class="{ 'is-invalid': form.errors.has('category_id') }"> 
                        </v-select> 
                        <!-- <input v-model="form.name_ar" type="text" dir="rtl" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('name_ar') }"> -->
                        <has-error :form="form" field="category_id"></has-error>
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label>Picture</label>
                        <input type="file" class="form-control" ref="fileupload" @change="onFileChanged($event)"   
                        capture :class="{ 'is-invalid': form.errors.has('file') }">
                        <has-error :form="form" field="file"></has-error>
                    </div>
                  
                </div> 
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" >{{$t('public.close')}}</button>
                    <a v-if="loader" class="btn btn-primary">
                      <ClipLoader style="float: left;" class="me-2" :loading="loader" :color="'#50a5f1'" :size="'17px'"></ClipLoader>
                      {{form.id?$t('public.edit'):$t('public.save')}}
                    </a>
                    <span v-else>
                      <button type="submit" class="btn btn-primary" >
                        {{form.id?$t('public.edit'):$t('public.save')}}
                      </button>
                    </span>   

                </div>
            </form>
        </div>
    </div>
    <!--end::Modal-->
</template>

<script>
import {Form} from 'vform'
import {HasError,AlertErrors} from 'vform/src/components/bootstrap5'
import ClipLoader from 'vue-spinner/src/ClipLoader.vue'

export default {
    components: {HasError,AlertErrors,ClipLoader},
    props: ['fetchData','categories'],
    data() {
        return {
            form: new Form({ 
                id:null,name_en:null,name_ar:null,file:null,category_id:null
            }), 
            loader:false,
            errors:null,
        };
    }, 
    methods: {
        create(){
            this.$refs.fileupload.value = null;

            this.form.reset();
            this.errors=null;
            $('#resourceModal').modal('show');
        },
        store(){ 
            this.loader = true;
            this.form.post("resources").then(({data}) => {
                if(data.success){
                    this.$swal.fire(this.$t('public.done'), "Resource has been saved successfully", 'success');
                    this.fetchData();
                    $('#resourceModal').modal('hide');
                }else{
                    this.$swal.fire({ icon: 'error',title: 'Sorry',text: data.message,}); 
                }
            })
            .catch((error) => {this.errors=error.response.data.errors_bag})
            .finally(() => this.loader = false);
        },  
        edit(form){ 
            this.$refs.fileupload.value = null;

            this.form.reset();
            this.form.fill(form);
            
            this.errors=null;
            $('#resourceModal').modal('show');
        },
        update(){
            this.loader = true;
            this.form.post("update_resource/"+this.form.id).then(({data}) => {
                this.fetchData();
                $('#resourceModal').modal('hide');
            })
            .catch((error) => {console.log("Error......")})
            .finally(() => this.loader = false);
        },  
        destroy(id) {
            this.$swal.fire({
                title: 'Warning',text: this.$t('public.areYouSureToDeleteThisItem',{item:this.$t('resources.single')}),
                confirmButtonText: this.$t('public.yes')+" ,"+this.$t('public.delete'),
                confirmButtonColor: '#3085d6',cancelButtonColor: '#d33',
                cancelButtonText: this.$t('public.cancel'),
                icon: this.$t('public.warning'),showCancelButton: true,
            }).then((result) => {
                if (result.value) {
                    this.$axios.delete('resources/'+id).then(response => {
                        this.$swal.fire(this.$t('public.done'), this.$t('public.deletedSuccessfully'), 'success');
                        this.fetchData();
                    }).catch(() => {
                        this.$swal.fire({icon: 'error',title: 'Sorry',text: 'An error occurred, please try again',}); 
                    });
                }
            })
        },
        onFileChanged($event) {
            const target = $event.target;
            if (target && target.files) {
                this.form.file = target.files[0];
            }
        },
    },
}
</script>
