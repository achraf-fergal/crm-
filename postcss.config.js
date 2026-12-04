export default (ctx) => {
    const file = (ctx.file || '').replace(/\\/g, '/');
    const isPublic = file.includes('public.css');

    return {
        plugins: {
            tailwindcss: isPublic ? false : {},
            autoprefixer: {},
        },
    };
};
