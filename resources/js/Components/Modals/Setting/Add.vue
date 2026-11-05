<template>
    <!--begin::Modal-->  
    <div class="modal fade" id="settingModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" :class="{'modal-xl':form.type=='long_text'}" role="document">
            <form @submit.prevent="update()" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Form</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div> 
                <div class="modal-body row"> 
                    <div class="col-12 mt-3">
                        <AlertErrors :form="form" />
                    </div> 
                    <div class="col-md-12 mt-3">
                        <label><span class='text-danger'>*</span> Title</label>
                        <input v-model="form.title" type="text" autocomplete="off" required
                        class="form-control" :class="{ 'is-invalid': form.errors.has('title') }">
                        <has-error :form="form" field="title"></has-error>
                    </div>  
                    <template v-if="form.type=='image'">
                        <div class="col-md-12 mt-3">
                            <label>Picture</label>
                            <input type="file" class="form-control" ref="fileupload" @change="onFileChanged($event)" accept="image/*"  
                            capture :class="{ 'is-invalid': form.errors.has('image') }">
                            <has-error :form="form" field="image"></has-error>
                        </div>
                    </template>
                    <template v-else-if="form.type=='long_text'">
                        <!-- <div class="col-md-12 mt-3">
                            <label>Value (In English)</label>
                            <textarea v-model="form.value_en" type="text" autocomplete="off" rows="5"   
                            class="form-control" :class="{ 'is-invalid': form.errors.has('value_en') }"></textarea>
                            <has-error :form="form" field="value_en"></has-error>
                        </div>  
                        <div class="col-md-12 mt-3">
                            <label>Value (In Arabic)</label>
                            <textarea v-model="form.value_ar" type="text" autocomplete="off" rows="5"
                            class="form-control" :class="{ 'is-invalid': form.errors.has('value_ar') }"></textarea>
                            <has-error :form="form" field="value_ar"></has-error>
                        </div>  -->
                        <ul class="nav nav-tabs mt-3" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" data-bs-toggle="tab" :href="'#tab-en'+index" role="tab">
                                    <span class="d-block d-sm-none"><i class="fas fa-home"></i></span>
                                    <span class="d-none d-sm-block">English</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" :href="'#tab-ar'+index" role="tab">
                                    <span class="d-block d-sm-none"><i class="far fa-user"></i></span>
                                    <span class="d-none d-sm-block">Arabic</span>
                                </a>
                            </li>
                            
                        </ul>
                        
                        <!-- Tab panes -->
                        <div class="tab-content p-3 text-muted">
                            <div class="tab-pane active" :id="'tab-en'+index" role="tabpane">
                                <QuillEditor :toolbar="toolbarOptions" v-model:content="form.value_en"  contentType="html"/>
                            </div>
                            <div class="tab-pane" :id="'tab-ar'+index" role="tabpane">
                                <QuillEditor :toolbar="toolbarOptions" v-model:content="form.value_ar"  contentType="html"/>
                            </div>
                        </div>
                    </template>
                    <template v-else>
                        <div class="col-md-12 mt-3">
                            <label>Value (In English)</label>
                            <input v-model="form.value_en" type="text" autocomplete="off"
                            class="form-control" :class="{ 'is-invalid': form.errors.has('value_en') }">
                            <has-error :form="form" field="value_en"></has-error>
                        </div>  
                        <div class="col-md-12 mt-3">
                            <label>Value (In Arabic)</label>
                            <input v-model="form.value_ar" type="text" dir="rtl" autocomplete="off" 
                            class="form-control" :class="{ 'is-invalid': form.errors.has('value_ar') }">
                            <has-error :form="form" field="value_ar"></has-error>
                        </div> 
                    </template>
                </div> 
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" >{{$t('public.close')}}</button>
                    <button type="submit" class="btn btn-primary" >{{$t('public.edit')}}</button>
                </div>
            </form>
        </div>
    </div>
    <!--end::Modal-->
</template>

<script>
import {Form} from 'vform'
import {HasError,AlertErrors} from 'vform/src/components/bootstrap5'
import "vue-select/dist/vue-select.css";
import { QuillEditor } from '@vueup/vue-quill'
import '@vueup/vue-quill/dist/vue-quill.snow.css';

export default {
    components: {HasError,AlertErrors,QuillEditor},
    props: ['fetchData'],
    data() {
        return {
            form: new Form({
                id:null,title:null,value_en:null,value_ar:null,image:null,type:null,
            }), 
            toolbarOptions :[
            ['bold', 'italic', 'underline'],
            [{ 'list': 'ordered'}, { 'list': 'bullet' }],
            [{ 'script': 'sub'}, { 'script': 'super' }], 
            [{ 'direction': 'rtl' },{ 'direction': 'ltr' }], 
            [{ 'size': ['small', false, 'large', 'huge'] }],
            [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
            // [{ 'color': [] }, { 'background': [] }], 
            [{ 'align': [] }],
            ['clean'] ,
            ],
            errors:null,
        };
    }, 
    methods: {
        edit(form){ 
            this.form.fill(form);
            this.form._method='PUT';
            this.errors=null;
            $('#settingModal').modal('show');
        },
        update(){
            this.form.post("site_data/"+this.form.id).then(({data}) => {
                this.fetchData();
                $('#settingModal').modal('hide');
            }).catch((error) => {console.log("Error......")})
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
