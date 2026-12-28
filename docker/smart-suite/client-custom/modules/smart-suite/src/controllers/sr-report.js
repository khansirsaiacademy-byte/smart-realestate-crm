Espo.define('smart-suite:controllers/sr-report', 'controllers/record', function (Dep) {

    return Dep.extend({

        actionRunner: function (options) {
            var isReturn = options.isReturn;

            if (this.getRouter().backProcessed) {
                isReturn = true;
            }

            var key = this.name + 'runner';

            if (!isReturn) {
                var stored = this.getStoredMainView(key);

                if (stored) {
                    this.clearStoredMainView(key);
                }
            }

            this.main('smart-suite:views/sr-report/runner', {
                id: options.id || null
            }, null, isReturn, key);
        },

        runner: function (options) {
            this.actionRunner(options);
        },
    });
});
