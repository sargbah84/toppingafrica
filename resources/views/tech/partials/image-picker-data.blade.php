{{-- Alpine state for picking product images; pair with tech.partials.image-fields. --}}
{
                 logo: null,
                 shots: [],
                 imageError: '',
                 {{-- Shrinks images in the browser, so uploads stay small and pages load quickly. --}}
                 resize(file, max, type) {
                     return new Promise((resolve, reject) => {
                         const img = new Image();
                         img.onload = () => {
                             const scale = Math.min(1, max / Math.max(img.width, img.height));
                             const canvas = document.createElement('canvas');
                             canvas.width = Math.max(1, Math.round(img.width * scale));
                             canvas.height = Math.max(1, Math.round(img.height * scale));
                             const ctx = canvas.getContext('2d');
                             if (type === 'image/jpeg') { ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, canvas.width, canvas.height); }
                             ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                             URL.revokeObjectURL(img.src);
                             resolve(canvas.toDataURL(type, 0.85));
                         };
                         img.onerror = () => reject(new Error('unreadable'));
                         img.src = URL.createObjectURL(file);
                     });
                 },
                 async pick(event, isLogo) {
                     this.imageError = '';
                     const files = Array.from(event.target.files);
                     event.target.value = '';
                     for (const file of files) {
                         try {
                             if (! ['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) throw new Error('type');
                             if (isLogo) { this.logo = await this.resize(file, 512, 'image/png'); }
                             else { this.shots.push(await this.resize(file, 1600, 'image/jpeg')); }
                         } catch (e) {
                             this.imageError = file.name + ' could not be read. Use a JPG, PNG or WebP image.';
                         }
                     }
                 },
             }
