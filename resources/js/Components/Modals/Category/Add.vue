<template>
    <!--begin::Modal-->  
    <div class="modal fade" id="categoryModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form @submit.prevent="form.id ? update() : store()" class="modal-content">
                <div class="modal-header">
                    <h5 v-if="form.id" class="modal-title">{{$t('public.editItem',{item:$t('categories.single')})}}</h5>
                    <h5 v-else class="modal-title">{{ $t('public.addNewItem',{item:$t('categories.single')}) }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div> 
                <div class="modal-body row"> 
                    <div class="col-12 mt-3">
                        <AlertErrors :form="form" />
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Category Name (In English)</label>
                        <input v-model="form.name_en" type="text" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('name_en') }">
                        <has-error :form="form" field="name_en"></has-error>
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Category Name (In Arabic)</label>
                        <input v-model="form.name_ar" type="text" dir="rtl" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('name_ar') }">
                        <has-error :form="form" field="name_ar"></has-error>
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
                id:null,name_en:null,name_ar:null
            }), 
            errors:null,
        };
    }, 
    methods: {
        create(){
            this.form.reset();
            this.errors=null;
            $('#categoryModal').modal('show');
        },
        store(){ 
            this.form.post("categories").then(({data}) => {
                if(data.success){
                    this.$swal.fire(this.$t('public.done'), "Category has been saved successfully", 'success');
                    this.fetchData();
                    $('#categoryModal').modal('hide');
                }else{
                    this.$swal.fire({ icon: 'error',title: 'Sorry',text: data.message,}); 
                }
            }).catch((error) => {this.errors=error.response.data.errors_bag})
        },  
        edit(form){ 
            this.form.fill(form);
            this.errors=null;
            $('#categoryModal').modal('show');
        },
        update(){
            this.form.put("categories/"+this.form.id).then(({data}) => {
                this.fetchData();
                $('#categoryModal').modal('hide');
            }).catch((error) => {console.log("Error......")})
        },  
        destroy(id) {
            this.$swal.fire({
                title: 'Warning',text: this.$t('public.areYouSureToDeleteThisItem',{item:this.$t('categories.single')}),
                confirmButtonText: this.$t('public.yes')+" ,"+this.$t('public.delete'),
                confirmButtonColor: '#3085d6',cancelButtonColor: '#d33',
                cancelButtonText: this.$t('public.cancel'),
                icon: this.$t('public.warning'),showCancelButton: true,
            }).then((result) => {
                if (result.value) {
                    this.$axios.delete('categories/'+id).then(response => {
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
                this.form.image = target.files[0];
            }
        },
    },
}
</script>
