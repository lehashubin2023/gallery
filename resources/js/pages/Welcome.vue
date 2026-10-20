<script setup lang="ts">
import { Head, defineProps } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
  images: Array,
  last: Number
});
console.log(props)
const files = ref<FileList | null>(null);
const grouping = ref('none');
const loading = ref(false);
const message = ref('');

const handleUpload = async () => {
  if (!files.value || files.value.length === 0) {
    message.value = 'Выберите файлы';
    return;
  }

  loading.value = true;
  message.value = '';

  const formData = new FormData();
  for (let i = 0; i < files.value.length; i++) {
    formData.append('images[]', files.value[i]);
  }
  if (grouping.value === 'group') {
    formData.append('save_as_group', '1');
  } else {
    formData.append('save_as_group', '0');
  }

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  try {
    const response = await fetch('/upload', {
      method: 'POST',
      body: formData,
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-Token': csrfToken,
      },
    });

    if (response.ok) {
      message.value = '✓ Файлы загружены успешно';
      files.value = null;
      (document.querySelector('input[type="file"]') as HTMLInputElement).value = '';
    } else {
      message.value = '✗ Ошибка при загрузке';
    }
  } catch (error) {
    message.value = '✗ Ошибка сети';
  } finally {
    loading.value = false;
  }
};
</script>

<template>
    <Head title="Home" />

    <div style="padding: 2rem; max-width: 500px; margin: 0 auto;">
      <h1>Загрузка файлов</h1>

      <div style="margin: 1rem 0;">
        <label style="display: block; margin-bottom: 0.5rem;">Тип группировки:</label>
        <label style="margin-right: 1rem;">
          <input v-model="grouping" type="radio" value="none" />
          Без группировки
        </label>
        <label>
          <input v-model="grouping" type="radio" value="group" />
          Группировать
        </label>
      </div>

      <div style="margin: 1rem 0;">
        <input
          type="file"
          multiple
          @change="(e: any) => files = e.target.files"
          style="display: block; margin-bottom: 1rem;"
        />
      </div>

      <button
        @click="handleUpload"
        :disabled="loading"
        style="padding: 0.5rem 1rem; cursor: pointer;"
      >
        {{ loading ? 'Загрузка...' : 'Отправить' }}
      </button>

      <div v-if="message" style="margin-top: 1rem; padding: 0.5rem; background: #f0f0f0; border-radius: 4px;">
        {{ message }}
      </div>
    </div>

    <div style="height: 100px;">
        <img with="200px" v-for="image in images.data" :key="image.url" :src="image.url" alt="">
    </div>
</template>
