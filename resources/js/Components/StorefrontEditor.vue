<template>
    <QuillEditor :toolbar="toolbar" @ready="loadEditor" @text-change="publishContent" />
</template>

<script setup>
import { watch } from 'vue';
import { QuillEditor } from '@vueup/vue-quill';
import '@vueup/vue-quill/dist/vue-quill.snow.css';

const props = defineProps({
    content: String,
    toolbar: Array,
});
const emit = defineEmits(['update:content']);
let editor;
let lastContent;

function loadEditor(instance) {
    editor = instance;
    loadContent(props.content);
}

function loadContent(content) {
    if (!editor || content === lastContent) {
        return;
    }

    lastContent = content;
    editor.setContents(editor.clipboard.convert({ html: content ?? '' }), 'silent');
}

function publishContent({ source }) {
    if (!editor || source !== 'user') {
        return;
    }

    lastContent = editor.getLength() > 1 ? editor.getSemanticHTML() : '';
    emit('update:content', lastContent);
}

watch(() => props.content, loadContent);
</script>
