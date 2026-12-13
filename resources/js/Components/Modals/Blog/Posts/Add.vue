<template>
    <!--begin::Modal-->  
    <div class="modal fade" id="productModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
            <form @submit.prevent="form.id ? update() : store()" class="modal-content">
                <div class="modal-header">
                    <h5 v-if="form.id" class="modal-title">Edit Blog</h5>
                    <h5 v-else class="modal-title">Add New Blog</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div> 
                <div class="modal-body row"> 
                    <div class="col-12 mt-3">
                        <AlertErrors :form="form" />
                        <span v-if="errors" class="text-danger">{{ errors }}</span>
                    </div> 
                    <div class="col-md-6 mt-3">
                        <label><span class='text-danger'>*</span>Title (In English)</label>
                        <input v-model="form.title_en" type="text" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('title_en') }">
                        <has-error :form="form" field="title_en"></has-error>
                    </div> 
                    <div class="col-md-6 mt-3">
                        <label><span class='text-danger'>*</span> Title  (In Arabic)</label>
                        <input v-model="form.title" type="text" dir="rtl" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('title') }">
                        <has-error :form="form" field="title"></has-error>
                    </div> 
                   
                    <div class="col-md-6 mt-3">
                        <label>Blog category</label>
                        <v-select :options="categories" label="name" :reduce="val => val.id" :clearable="false"
                            v-model="form.category_id" class="vselect w-100" :class="{ 'is-invalid': form.errors.has('category_id') }"> 
                        </v-select> 
                        <!-- <input v-model="form.name_ar" type="text" dir="rtl" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('name_ar') }"> -->
                        <has-error :form="form" field="category_id"></has-error>
                    </div> 
                    <div class="col-md-6 mt-3">
                        <img v-if="form.image_preview" :src="form.image_preview" style="width:100px;height:100px;" class="img-fluid"/>
                        <label>Picture</label>
                        <input type="file" class="form-control" ref="fileupload" @change="onFileChanged($event)" accept="image/*"  
                        capture :class="{ 'is-invalid': form.errors.has('image') }">
                        <has-error :form="form" field="image"></has-error>
                    </div>

                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Short Description (In English)</label>
                        <textarea v-model="form.excerpt" style="height: 100px;" type="text" autocomplete="off" 
                        class="form-control" :class="{ 'is-invalid': form.errors.has('excerpt') }"></textarea>
                        <has-error :form="form" field="excerpt"></has-error>
                    </div> 

                    <div class="col-md-6 mt-3">
                        <label><span class='text-danger'>*</span> Slug </label>
                        <input v-model="form.slug" type="text" dir="ltr" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('slug') }">
                        <has-error :form="form" field="slug"></has-error>
                    </div>
                    <div class="col-md-6 mt-3">
                        <label><span class='text-danger'>*</span> Status </label>
                        <select v-model="form.status" class="form-select" :class="{ 'is-invalid': form.errors.has('status') }">
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                        </select>
                        <has-error :form="form" field="status"></has-error>
                    </div>
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Meta Title </label>
                        <input v-model="form.meta_title" type="text" dir="ltr" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('meta_title') }">
                        <has-error :form="form" field="meta_title"></has-error>
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Meta Keywords (put keyword comma ',' saprated ) </label>
                        <input v-model="form.meta_keyword" type="text" dir="ltr" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('meta_keyword') }">
                        <has-error :form="form" field="meta_keyword"></has-error>
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Meta Description </label>
                         <textarea v-model="form.meta_description" style="height: 100px;" type="text" autocomplete="off" 
                        class="form-control" :class="{ 'is-invalid': form.errors.has('meta_description') }"></textarea>
                        <has-error :form="form" field="meta_description"></has-error>
                    </div> 

                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Description (In English)</label>
                        <textarea v-model="form.body_en" style="height: 200px;" type="text" autocomplete="off" 
                        class="form-control" :class="{ 'is-invalid': form.errors.has('body_en') }"></textarea>
                        <has-error :form="form" field="body_en"></has-error>
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Description (In Arabic)</label>
                        <textarea v-model="form.body" style="height: 200px;" type="text" dir="rtl" autocomplete="off" 
                        class="form-control" :class="{ 'is-invalid': form.errors.has('body') }"></textarea>
                        <has-error :form="form" field="body"></has-error>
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
    props: ['fetchData','categories'],
    data() {
        return {
            form: new Form({ 
                id:null,title_en:null,title:null,image:null,category_id:null,
                body:null,body_en:null,price:null,discount:0,image_preview:null,slug:null,
                meta_title:null,meta_description:null,excerpt:null,status:"draft",canonical_url:null,meta_keyword:null
            }), 
            errors:null,
        };
    }, 
    methods: {
        create(){
            if (this.categories.length == 0) {
                this.$swal.fire({ icon: 'error',title: 'Sorry',text: 'Please add categories first',});
                return;
            }
            this.$refs.fileupload.value = null;

            this.form.reset();
            this.errors=null;
            $('#productModal').modal('show');
        },
        store(){ 
            this.form.post("blogs_posts_save").then(({data}) => {
                if(data.success){
                    this.$swal.fire(this.$t('public.done'), "Blog has been saved successfully", 'success');
                    this.fetchData();
                    $('#productModal').modal('hide');
                }else{
                    this.$swal.fire({ icon: 'error',title: 'Sorry',text: data.message,}); 
                }
            }).catch((error) => {this.errors=error.response.data.errors_bag})
        },  
        edit(form){ 
            if (this.categories.length == 0) {
                this.$swal.fire({ icon: 'error',title: 'Sorry',text: 'Please add categories first',});
                return;
            }
            this.$refs.fileupload.value = null;

            this.form.fill(form);
            this.form.image = null;
            // console.log(this.form.image );
            
            this.errors=null;
            $('#productModal').modal('show');
        },
        update(){
            this.form.post("blogs_posts_update/"+this.form.id).then(({data}) => {
                this.$swal.fire(this.$t('public.done'), "Blog has been update successfully", 'success');
                this.fetchData();
                $('#productModal').modal('hide');
            })
        },  
        destroy(id) {
            this.$swal.fire({
                title: 'Warning',text: this.$t('Are you sure want to Delete this Blog?',{item:this.$t('products.single')}),
                confirmButtonText: this.$t('public.yes')+" ,"+this.$t('public.delete'),
                confirmButtonColor: '#3085d6',cancelButtonColor: '#d33',
                cancelButtonText: this.$t('public.cancel'),
                icon: this.$t('public.warning'),showCancelButton: true,
            }).then((result) => {
                if (result.value) {
                    this.$axios.delete('blogs_posts_delete/'+id).then(response => {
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
                //console.log(target.files[0]);
                this.form.image_preview = URL.createObjectURL(target.files[0]);
                this.form.image = target.files[0];
            }
        },
    },
}
</script>
