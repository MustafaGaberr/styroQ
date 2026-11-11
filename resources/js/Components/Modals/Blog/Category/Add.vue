<template>
    <!--begin::Modal-->  
    <div class="modal fade" id="shopCategoryModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form @submit.prevent="form.id ? update() : store()" class="modal-content">
                <div class="modal-header">
                    <h5 v-if="form.id" class="modal-title">{{$t('public.editItem',{item:$t('product_categories.single')})}}</h5>
                    <h5 v-else class="modal-title">{{ $t('public.addNewItem',{item:$t('product_categories.single')}) }}</h5>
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
                        <has-error :form="form" field="name"></has-error>
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Category Name (In Arabic)</label>
                        <input v-model="form.name" type="text" dir="rtl" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('name') }">
                        <has-error :form="form" field="name"></has-error>
                    </div> 

                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Meta Title</label>
                        <input v-model="form.meta_title" type="text" dir="ltr"  autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('meta_title') }">
                        <has-error :form="form" field="meta_title"></has-error>
                    </div> 

                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Meta Description</label>
                        <input v-model="form.meta_description" dir="ltr" type="text"  autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('meta_description') }">
                        <has-error :form="form" field="meta_description"></has-error>
                    </div> 

                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Slug</label>
                        <input v-model="form.slug" dir="ltr" type="text"  autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('slug') }">
                        <has-error :form="form" field="slug"></has-error>
                    </div> 
                    
                </div> 
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" >{{$t('public.close')}}</button>
                    <button v-if="form.id" type="submit" class="btn btn-primary" >{{$t('public.edit')}}</button>
                    <button v-else type="submit" class="btn btn-primary" >{{$t('public.save')}}</button>
                    <button v-if="form.id" type="button" @click="destroy(form.id)" class="btn btn-danger" >{{$t('public.delete')}}</button>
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
                id:null,
                name_en:null,
                name:null,
                meta_title:null,
                meta_description:null,
                slug:null,
            }), 
            errors:null,
        };
    }, 
    methods: {
        create(){
            this.form.reset();
            this.errors=null;
            $('#shopCategoryModal').modal('show');
        },
        store(){ 
            this.form.post("blogs_categories_save").then(({data}) => {
                if(data.success){
                    this.$swal.fire(this.$t('public.done'), "Category has been saved successfully", 'success');
                    this.fetchData();
                    $('#shopCategoryModal').modal('hide');
                }else{
                    this.$swal.fire({ icon: 'error',title: 'Sorry',text: data.message,}); 
                }
            }).catch((error) => {this.errors=error.response.data.errors_bag})
        },  
        edit(form){ 
            this.form.fill(form);
            this.errors=null;
            $('#shopCategoryModal').modal('show');
        },
        update(){
            this.form.put("blogs_categories_update/"+this.form.id).then(({data}) => {
                this.fetchData();
                $('#shopCategoryModal').modal('hide');
            }).catch((error) => {console.log("Error......")})
        },  
        destroy(id) {
            this.$swal.fire({
                title: 'Warning',text: this.$t('public.areYouSureToDeleteThisItem',{item:this.$t('product_categories.single')}),
                confirmButtonText: this.$t('public.yes')+" ,"+this.$t('public.delete'),
                confirmButtonColor: '#3085d6',cancelButtonColor: '#d33',
                cancelButtonText: this.$t('public.cancel'),
                icon: this.$t('public.warning'),showCancelButton: true,
            }).then((result) => {
                if (result.value) {
                    this.$axios.delete('blogs_categories_delete/'+id).then(response => {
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
